<?php
namespace App\Http\Controllers;
use App\Services\Knowledge\{KnowledgeEngine,ConversationGuide,ContextualKnowledge};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class AssistApiController extends Controller {
 private function owner(Request $r) { $key=$r->header('X-Chat-Owner'); if($key===null)return null; abort_unless(is_string($key)&&preg_match('/^[a-f0-9]{64}$/D',$key),422); return hash('sha256',$key); }
 public function history(Request $r) {
  $owner=$this->owner($r); abort_unless($owner!==null,403);
  $d=$r->validate(['operation'=>'required|in:list,open,rename,archive,restore,delete','id'=>'nullable|uuid','title'=>'nullable|string|max:100','search'=>'nullable|string|max:100','page'=>'nullable|integer|min:1|max:10000','archived'=>'nullable|boolean']);
  $q=DB::table('conversations')->where('installation_id',$r->attributes->get('installation')->id)->where('history_owner',$owner)->whereNull('history_deleted_at');
  if($d['operation']==='list') { $q=($d['archived']??false)?$q->whereNotNull('history_archived_at'):$q->whereNull('history_archived_at'); if(!empty($d['search']))$q->where('history_title','like','%'.$d['search'].'%'); return response()->json($q->orderByDesc('updated_at')->orderBy('id')->paginate(20,['id','history_title','updated_at'],'page',$d['page']??1)); }
  $q->where('id',$d['id']??''); abort_unless($q->exists(),404);
  if($d['operation']==='open') { $row=$q->first(); $messages=DB::table('conversation_messages')->where('conversation_id',$row->id)->orderByDesc('created_at')->orderByDesc('id')->paginate(30,['id','question','answer','status','helpful','created_at','presentation'],'page',$d['page']??1); return response()->json(['conversation'=>$row->id,'title'=>$row->history_title,'archived'=>$row->history_archived_at!==null,'messages'=>$messages,'presentation'=>json_decode($row->assist_context??'{}',true)['presentation']??null]); }
  $values=match($d['operation']){'rename'=>['history_title'=>trim($r->validate(['title'=>'required|string|max:100'])['title'])],'archive'=>['history_archived_at'=>now()],'restore'=>['history_archived_at'=>null],'delete'=>['history_deleted_at'=>now()]}; $q->update($values); return response()->json(['saved'=>true]);
 }
 public function stream(Request $request, KnowledgeEngine $engine, ConversationGuide $guide, ContextualKnowledge $contextual) {
  return response()->stream(function()use($request,$engine,$guide,$contextual){
   $emit=static function(array $event){echo json_encode($event,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";if(ob_get_level())ob_flush();flush();};
   $emit(['type'=>'progress','stage'=>'start']);
   try{$response=$this->ask($request,$engine,$guide,$contextual);$emit(['type'=>'done','http_status'=>$response->getStatusCode(),'result'=>$response->getData(true)]);}catch(\Throwable $e){report($e);$emit(['type'=>'error','message'=>'Não foi possível concluir a consulta.']);}
  },200,['Content-Type'=>'application/x-ndjson','Cache-Control'=>'no-cache, no-transform','X-Accel-Buffering'=>'no']);
 }
 public function ask(Request $request, KnowledgeEngine $engine, ConversationGuide $guide, ContextualKnowledge $contextual) {
  $installation=$request->attributes->get('installation');$product=$installation->product_id;
  $data=$request->validate(['question'=>'required|string|max:1000','conversation_id'=>'nullable|uuid','article_id'=>'nullable|integer|min:1','module_id'=>['nullable','integer',Rule::exists('product_modules','id')->where('product_id',$product)],'version'=>'nullable|string|max:100']);
  $owner=$this->owner($request);
  $module=$data['module_id']??null;$version=$data['version']??null;
  return DB::transaction(function()use($data,$installation,$product,$module,$version,$engine,$guide,$owner,$contextual,$request){
   $conversation=$data['conversation_id']??null;
   $row=$conversation?DB::table('conversations')->where('id',$conversation)->where('installation_id',$installation->id)->where('history_owner',$owner)->whereNull('history_deleted_at')->whereNull('history_archived_at')->lockForUpdate()->first():null;
   if($conversation&&!$row)return response()->json(['message'=>'Conversa não encontrada.'],404);
   $state=json_decode($row->assist_context??'null',true)?:[];
   if(($state['version']??null)!==$version||($state['scope']??null)!==$module)$state=[];
   $trace=null;
   $scope=$guide->scope($product,$module,$version);$intent=$guide->intent($data['question']);$direct=false;
   $last=isset($state['article'])?(clone $scope)->find($state['article']):null;
   if(isset($data['article_id'])){
    if(!in_array($data['article_id'],$state['offered']??[],false))return response()->json(['message'=>'Sugestão indisponível.'],422);
    $article=(clone $scope)->find($data['article_id']);if(!$article)return response()->json(['message'=>'Sugestão indisponível.'],422);
    $state['guided']=false;$state['step']=0;unset($state['clarification'],$state['plan_revision']);$result=$guide->direct($article,'full',$state);$direct=true;
   }elseif($intent==='support'||$intent==='thanks'){$result=['status'=>'answered','answer'=>$intent==='support'?'Claro{nome}! Nossa equipe de suporte pode ajudar você diretamente pelo botão de suporte.':$guide->farewell($data['question']),'article_id'=>null,'suggestions'=>[]];$direct=true;
   }elseif($intent==='new_topic'){$state=[];$result=['status'=>'answered','answer'=>'Qual é sua nova dúvida?','article_id'=>null];$direct=true;}elseif($last&&$intent!=='search'){$result=$guide->direct($last,$intent,$state,$data['question']);$direct=true;
   }else{
    $result=$engine->search($data['question'],$product,$module,$version);
    if($result['status']!=='answered'&&$last){$contextModule=$last->category->product_module_id;$related=$engine->search($data['question'],$product,$contextModule,$version);$result['suggestions']=$related['suggestions'];if(!$result['suggestions'])$result['suggestions']=[['article_id'=>$last->id,'question'=>$last->title]];}
    $parts=ContextualKnowledge::parts($data['question']);
    {
     $trace=$contextual->resolve($data['question'],$product,$module,$version,$last?->title,$state['recent_articles']??[]);
     if($trace['sources']&&(!empty($trace['conflicts'])||count($parts)>1||$result['status']!=='answered'||ContextualKnowledge::referential($result['nlp']['normalized']??''))){
      $answer=implode("\n\n",$trace['blocks']);
      if($trace['missing'])$answer.="\n\nNão encontrei conhecimento seguro para: ".implode('; ',$trace['missing']);
      $result=['status'=>'answered','answer'=>$answer,'article_id'=>$trace['sources'][0]['article_id'],'suggestions'=>$trace['suggestions'],'actions'=>['Aprender passo a passo']];
      if($last&&($state['guided']??false)){$result['article_id']=$last->id;$result['actions']=['Continuar','Ver procedimento completo'];}
      $direct=true;
     }else{if($trace['suggestions'])$result['suggestions']=$trace['suggestions'];if(!$trace['sources']&&(count($parts)>1||ContextualKnowledge::referential($result['nlp']['normalized']??''))){$result['status']='uncertain';$result['answer']=null;$result['article_id']=null;}}
    }
    if(!$direct&&empty($trace['ambiguities'])&&($state['guided']??false)&&$last&&(($result['status']!=='answered'&&$guide->relatesTo($last,$data['question']))||$result['article_id']==$last->id)){ $result=$guide->direct($last,'follow',$state,$data['question']);$direct=true; } elseif(!$direct&&$result['status']==='answered'){$state['guided']=false;unset($state['clarification'],$state['plan_revision']);$result['actions']=['Aprender passo a passo'];$state['step']=0;}
   }
   if($result['article_id']){$state['recent_articles']=array_slice(array_values(array_unique(array_merge(array_column($trace['sources']??[],'article_id'),[$result['article_id']],$state['recent_articles']??[]))),0,32);$state['article']=$result['article_id'];$state['attempts']=0;}elseif(!$direct){$state['attempts']=($state['attempts']??0)+1;}
   $state['version']=$version;$state['scope']=$module;$state['offered']=array_column($result['suggestions']??[],'article_id');
   $support=$intent==='support'||($state['attempts']??0)>=3;
   if(!$conversation){$conversation=(string)Str::uuid();DB::table('conversations')->insert(['id'=>$conversation,'installation_id'=>$installation->id,'history_owner'=>$owner,'history_title'=>Str::limit($data['question'],100,''),'created_at'=>now(),'updated_at'=>now()]);}
   if($trace===null&&$result['article_id']){$source=(clone $scope)->find($result['article_id']);if($source)$trace=['sources'=>[['article_id'=>$source->id,'title'=>$source->title,'version'=>$source->version,'answer_hash'=>hash('sha256',$source->answer)]],'mode'=>'guided_or_selected'];}
   if($trace!==null){unset($trace['blocks']);$state['context_trace']=$trace;}else unset($state['context_trace']);
   $presentation=['context_trace'=>$trace,'actions'=>$result['actions']??[],'progress'=>$result['progress']??null,'suggestions'=>$result['suggestions']??[],'support_required'=>$support];$state['presentation']=$presentation;
   $message=(string)Str::uuid();DB::table('conversation_messages')->insert(['id'=>$message,'conversation_id'=>$conversation,'question'=>$data['question'],'answer'=>$result['answer'],'status'=>$result['status'],'article_id'=>$result['article_id'],'presentation'=>json_encode($presentation,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]+(!$direct&&config('nera-learning.enabled')?app(\App\Services\Learning\DecisionEvidence::class)->capture($result,$product,$module,$version):[]));
   DB::table('conversations')->where('id',$conversation)->update(['assist_context'=>json_encode($state,JSON_THROW_ON_ERROR),'updated_at'=>now()]);
   return response()->json(['conversation_id'=>$conversation,'message_id'=>$message,'status'=>$result['status'],'answer'=>$result['answer'],'article_id'=>$result['article_id'],'suggestions'=>$result['suggestions']??[],'actions'=>$result['actions']??[],'support_required'=>$support,'progress'=>$result['progress']??null,'context_trace'=>$trace]);
  });
 }
 public function feedback(Request $request,string $message) {
  $data=$request->validate(['helpful'=>'required|boolean']);$installation=$request->attributes->get('installation');
  $query=DB::table('conversation_messages')->where('id',$message)->whereIn('conversation_id',DB::table('conversations')->where('installation_id',$installation->id)->where('history_owner',$this->owner($request))->whereNull('history_deleted_at')->select('id'));
  if(!$query->exists())return response()->json(['message'=>'Mensagem não encontrada.'],404);
  $query->update(['helpful'=>$data['helpful'],'updated_at'=>now()]+(config('nera-learning.enabled')?['learning_feedback_at'=>now()]:[]));return response()->json(['saved'=>true]);
 }
}
