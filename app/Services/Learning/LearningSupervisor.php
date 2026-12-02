<?php
namespace App\Services\Learning;
use App\Models\KnowledgeArticle;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\ValidationException;
class LearningSupervisor {
 private function fail(string $message): never {throw ValidationException::withMessages(['learning'=>$message]);}
 private function audit($s,string $action,array $snapshot): void {DB::table('learning_revisions')->insert(['suggestion_id'=>$s->id,'user_id'=>auth()->id(),'action'=>$action,'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);}
 private function article($s): KnowledgeArticle {
  $a=KnowledgeArticle::lockForUpdate()->findOrFail($s->article_id);$a->load('category.module');
  if((int)$a->category->module->product_id!==(int)$s->product_id || ($s->module_id!==null && (int)$a->category->product_module_id!==(int)$s->module_id) || ($a->version?:null)!==($s->version?:null) || $a->status!=='published')$this->fail('Artigo fora do contexto ou não publicado.');
  return $a;
 }
 private function revision(KnowledgeArticle $a): int {return $a->revisions()->create(['user_id'=>auth()->id(),'snapshot'=>$a->load('questions','keywords','tags')->toArray()])->id;}
 public function decide(int $id,string $action,array $data): void {
  Gate::authorize('learning.review');
  DB::transaction(function()use($id,$action,$data){
   $s=DB::table('learning_suggestions')->where('id',$id)->lockForUpdate()->first();abort_unless($s,404);
   if(!hash_equals(hash('sha256',json_encode($s,JSON_THROW_ON_ERROR)),$data['etag']))$this->fail('Sugestão atualizada. Reabra a revisão.');
   $snapshot=['type'=>$s->type,'note'=>$data['note']??null,'context'=>['product'=>$s->product_id,'module'=>$s->module_id,'version'=>$s->version]];
   if($action==='revert'){
    Gate::authorize('learning.rollback');if($s->status!=='applied')$this->fail('Somente aprendizados aplicados podem ser revertidos.');
    $event=DB::table('learning_revisions')->where('suggestion_id',$id)->where('action','approve')->latest('id')->first();$old=json_decode($event->snapshot,true,512,JSON_THROW_ON_ERROR);
    Gate::authorize('knowledge-articles.update');$a=KnowledgeArticle::lockForUpdate()->findOrFail($old['article']);
    if((int)$a->revisions()->max('id')!==$old['revision'])$this->fail('Artigo alterado após aprovação. Revise manualmente.');
    if($s->type==='alternative'){$q=$a->questions()->whereKey($old['question'])->first();if(!$q||$q->text!==$old['text'])$this->fail('Pergunta alterada.');$q->delete();}
    elseif($s->type==='gap'){if($a->status!=='draft')$this->fail('Rascunho alterado.');$a->update(['status'=>'archived']);}else $this->fail('Tipo não reversível.');
    $this->revision($a);$snapshot['previous_event']=$event->id;$status='reverted';
   }else{
    if($s->status!=='pending')$this->fail('Sugestão já decidida.');
    if($action==='reject')$status='rejected';
    elseif($action==='approve'){
     $status='reviewed';
     if($s->type==='alternative'){
      Gate::authorize('knowledge-articles.update');$a=$this->article($s);$text=trim($data['text']??'');if(!$text||preg_match('/[\r\n@0-9]|senha|password|token|cpf|cnpj/i',$text))$this->fail('Informe pergunta sem dados pessoais ou segredos.');
      if($a->questions()->count()>=100||$a->questions()->where('text',$text)->exists()||strcasecmp($a->title,$text)===0)$this->fail('Pergunta duplicada ou limite atingido.');
      $q=$a->questions()->create(['text'=>$text]);$snapshot+=['article'=>$a->id,'question'=>$q->id,'text'=>$text,'revision'=>$this->revision($a)];$status='applied';
     }elseif($s->type==='gap'){
      Gate::authorize('knowledge-articles.store');$title=trim($data['text']??'');if(!$title||preg_match('/[\r\n@0-9]|senha|password|token|cpf|cnpj/i',$title))$this->fail('Informe título sem dados pessoais.');
      $category=DB::table('knowledge_categories as c')->join('product_modules as m','m.id','=','c.product_module_id')->where('c.id',$data['category_id']??0)->where('m.product_id',$s->product_id)->when($s->module_id!==null,fn($q)=>$q->where('m.id',$s->module_id))->first(['c.id']);if(!$category)$this->fail('Categoria fora do contexto.');
      $a=KnowledgeArticle::create(['knowledge_category_id'=>$category->id,'title'=>$title,'answer'=>'','status'=>'draft','priority'=>0,'version'=>$s->version,'user_id'=>auth()->id()]);$snapshot+=['article'=>$a->id,'revision'=>$this->revision($a)];$status='applied';
     }elseif(!in_array($s->type,['review','synonym'],true))$this->fail('Tipo desconhecido.');
    }else $this->fail('Ação inválida.');
   }
   $this->audit($s,$action,$snapshot);DB::table('learning_suggestions')->where('id',$id)->update(['status'=>$status,'updated_at'=>now()]);
  });
 }
}
