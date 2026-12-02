<?php
namespace App\Services\Knowledge;
use App\Models\KnowledgeArticle;
use App\Services\NLP\TextProcessor;
use App\Services\Search\Bm25Searcher;
use App\Services\Search\Concepts;
use App\Services\Search\Spelling;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class KnowledgeEngine {
 public function __construct(private TextProcessor $processor, private Ranker $ranker, private Bm25Searcher $searcher, private Spelling $spelling) {}

 private array $productCfg=[];
 private static ?bool $hasSettingsColumn=null;
 /**
  * Ajustes de compreensão do produto (products.nlp_settings). Nunca derruba o chat: se a coluna ainda não
  * existe (migration pendente) ou a leitura falha, usa os padrões do motor e registra o problema.
  */
 private function productConfig(int $product): array {
  return $this->productCfg[$product]??=(function() use($product){
   $d=[];
   try{
    self::$hasSettingsColumn??=Schema::hasColumn('products','nlp_settings');
    if(self::$hasSettingsColumn){
     $raw=DB::table('products')->where('id',$product)->value('nlp_settings');
     $d=is_string($raw)?(json_decode($raw,true)?:[]):(is_array($raw)?$raw:[]);
    }
   }catch(\Throwable $e){report($e);}
   return ['concept_ignore'=>array_values((array)($d['concept_ignore']??config('nera-engine.concept_ignore',[]))),'concept_optional'=>array_values((array)($d['concept_optional']??config('nera-engine.concept_optional',[]))),'concept_aliases'=>(array)($d['concept_aliases']??config('nera-engine.concept_aliases',[]))];
  })();
 }
 public function search(string $question,int $product,?int $module=null,?string $version=null): array {
  $nlp=$this->processor->process($question,$product);
  // "não sei / não entendo" fala do usuário, não nega a ação perguntada: não pode acionar o filtro de negação.
  $withoutHelpSeeking=trim((string)preg_replace('/\bnao (sei|entendo|entendi|compreendo|sabia)\b( como| o que| onde)?/',' ',$nlp['normalized']));
  if($withoutHelpSeeking!==''&&$withoutHelpSeeking!==$nlp['normalized']){$nlp=$this->processor->process($withoutHelpSeeking,$product);}
  $tokens=$nlp['kept'];
  $base=KnowledgeArticle::query()->where('status','published')->whereHas('category.module',fn($q)=>$q->where('product_id',$product)->when($module,fn($q)=>$q->whereKey($module)))->where(function($q)use($version){$q->whereNull('version')->orWhere('version','');if($version!==null)$q->orWhere('version',$version);});
  // Escopo + índice em dia + correção de digitação baseada no vocabulário da própria base.
  $scopeIds=(clone $base)->pluck('id')->all();
  $this->searcher->ensureIndexed($scopeIds);
  $corrections=[];
  if($tokens){$typed=array_values(array_filter(explode(' ',$nlp['normalized']),fn($t)=>$t!==''));$spell=$this->spelling->correct($typed);if($spell['corrections']){$corrections=$spell['corrections'];$nlp=$this->processor->process(implode(' ',$spell['tokens']),$product);$tokens=$nlp['kept'];}}
  // Candidatos: índice invertido BM25 local (sem limite artificial de varredura) + palavras-chave/tags.
  $terms=array_values(array_unique(array_merge($tokens,SemanticEvidence::concepts($tokens))));
  $bm25=$tokens?$this->searcher->search($terms,$scopeIds,60):[];
  $expanded=$tokens?$this->searcher->search(array_values(array_unique(array_merge($terms,Concepts::expand($tokens)))),$scopeIds,80):[];
  $metadata=(clone $base)->where(function($q)use($tokens){$q->whereHas('keywords',fn($k)=>$k->whereIn('text',$tokens))->orWhereHas('tags',fn($t)=>$t->whereIn('name',$tokens));})->limit(100)->pluck('id')->all();
  $ids=array_values(array_unique(array_merge(array_column($bm25,'article_id'),array_column($expanded,'article_id'),$metadata)));
  $truncated=false;
  $ranked=[]; $related=[]; $byId=[]; $cover=[]; $topicTokens=array_diff($tokens,['nao','sem','nem','nunca','jamais']);
  $hasNegation=count($topicTokens)!==count($tokens); $productCfg=$this->productConfig($product); $ignore=$productCfg['concept_ignore']; $aliases=$productCfg['concept_aliases']; $optional=$productCfg['concept_optional']; $qOverlap=[]; $queryConcepts=Concepts::of(array_values($topicTokens),true,$ignore,$aliases);
  // Process only short labels; do not let long answers dominate the score.
  foreach((clone $base)->whereIn('id',$ids)->with(['questions','keywords','tags'])->get() as $article){
   $byId[$article->id]=$article; $score=0; $matched=''; $relatedScore=0; $relatedLabel='';
   foreach(array_merge([$article->title],$article->questions->pluck('text')->all()) as $label){
    $candidate=$this->processor->process($label,$product); $s=max($this->ranker->score($tokens,$candidate['kept']),SemanticEvidence::score($tokens,$candidate['kept']));
     $ct=array_diff($candidate['kept'],['nao','sem','nem','nunca','jamais']);
    if(!$hasNegation&&$queryConcepts&&count($ct)===count($candidate['kept'])){$lc=Concepts::of(array_values($ct),false,$ignore,$aliases);$o=count(array_intersect($lc,$queryConcepts));if($o>($qOverlap[$article->id]??0))$qOverlap[$article->id]=$o;$core=array_diff($lc,$optional);if((count($lc)>=2&&!array_diff($lc,$queryConcepts))||(count($core)>=2&&!array_diff($core,$queryConcepts))){if($o>($cover[$article->id]??0))$cover[$article->id]=$o;}}
    $common=count(array_intersect(array_unique($topicTokens),array_unique($ct)));
    $rs=$this->ranker->score(array_values($topicTokens),array_values($ct));
    if($common>=2 && $rs>=0.25 && $rs>$relatedScore){$relatedScore=$rs;$relatedLabel=$label;}
    if($nlp['intent'] && $candidate['intent'] && $nlp['intent']!==$candidate['intent']) $s=0;
    if($s>$score){$score=$s;$matched=$label;}
   }
   foreach(array_merge($article->keywords->pluck('text')->all(),$article->tags->pluck('name')->all()) as $label){$meta=$this->processor->process($label,$product)['kept'];$overlap=count(array_intersect(array_unique($topicTokens),array_unique($meta)));if($overlap>=1){$ms=0.25*$this->ranker->score(array_values($topicTokens),$meta);if($ms>$relatedScore){$relatedScore=$ms;$relatedLabel=$article->title;}}}
   if($relatedScore>0)$related[]=['article_id'=>$article->id,'question'=>$relatedLabel,'score'=>$relatedScore];
   if($score>0)$ranked[]=['id'=>$article->id,'title'=>$article->title,'answer'=>$article->answer,'score'=>$score,'matched'=>$matched,'priority'=>$article->priority];
  }
  usort($ranked,fn($a,$b)=>($b['score']<=>$a['score'])?:($b['priority']<=>$a['priority'])?:($a['id']<=>$b['id']));
  usort($related,fn($a,$b)=>($b['score']<=>$a['score'])?:($a['article_id']<=>$b['article_id']));
  $first=$ranked[0]??null; $second=$ranked[1]??null;
  $accepted=$first && trim((string)$first['answer'])!=='' && count(array_unique($tokens))>=2 && $first['score']>=max(0.85,min(1,(float)config('nera-engine.minimum_score',0.85))) && (!$second || $first['score']-$second['score']>=max(0.12,min(1,(float)config('nera-engine.minimum_margin',0.12))) || ($first['score']>=0.999 && $first['score']-$second['score']>=0.05)) && !$truncated;
  if ($accepted) {
   $adjustment=app(\App\Services\Learning\ConfidenceCalibrator::class)->adjustment($product,$module,$version,$first['id'],$first['answer']);
   $accepted=$first['score']>=min(1,max(0.85,min(1,(float)config('nera-engine.minimum_score',0.85)))+$adjustment);
  }
   $reason=$accepted?'accepted':($truncated?'truncated':(!$first?'no_match':($second&&$first['score']-$second['score']<max(0.12,(float)config('nera-engine.minimum_margin',0.12))?'ambiguous':'low_confidence')));
  $result=['reason'=>$reason,'status'=>$accepted?'answered':($first?'uncertain':'unanswered'),'answer'=>$accepted?$first['answer']:null,'article_id'=>$accepted?$first['id']:null,'suggestions'=>array_map(fn($r)=>array_diff_key($r,['score'=>true]),array_slice(array_values(array_filter($related,fn($r)=>!$accepted||$r['article_id']!==$first['id'])),0,5)),'nlp'=>$nlp,'truncated'=>$truncated,'candidates'=>array_map(fn($r)=>array_diff_key($r,['answer'=>true]),array_slice($ranked,0,5))];
  $result['corrections']=$corrections;
  $result['debug']=['concepts'=>$queryConcepts,'cover'=>$cover,'overlap'=>$qOverlap];
  // Arbitragem por conceitos. Pergunta idêntica ao rótulo (pontuação 1,0) nunca é revista.
  // Conceitos cobertos = conceitos do rótulo presentes na pergunta; "conflito" = outro artigo cobre mais da pergunta.
  $conflict=function(int $id) use(&$qOverlap){$mine=$qOverlap[$id]??0;foreach($qOverlap as $other=>$o){if((int)$other!==$id&&$o>$mine)return true;}return false;};
  $exact=$result['status']==='answered'&&$first&&$first['score']>=0.999;
  if(!$exact){
   $conceptTop=null;
   if($cover&&count(array_unique($tokens))>=2){arsort($cover);$coverIds=array_keys($cover);$tie=isset($coverIds[1])&&$cover[$coverIds[1]]===$cover[$coverIds[0]];if(!$tie)$conceptTop=(int)$coverIds[0];}
   $article=$conceptTop!==null?($byId[$conceptTop]??null):null;
   if($article&&trim((string)$article->answer)!==''&&!$conflict($conceptTop)){
    $result['status']='answered';$result['reason']='accepted_concept';$result['answer']=$article->answer;$result['article_id']=$article->id;
    $result['suggestions']=array_values(array_filter($result['suggestions'],fn($r)=>(int)$r['article_id']!==(int)$article->id));
   }elseif($result['status']==='answered'&&$conflict((int)$result['article_id'])){
    $result['status']='uncertain';$result['reason']='conflict';$result['answer']=null;$result['article_id']=null;
   }
  }
  // Resgate por evidência lexical: só quando TODOS os termos da pergunta aparecem no artigo,
  // com margem sobre o segundo colocado, sem negação e sem divergir do melhor rótulo.
  if($result['status']!=='answered'&&config('nera-engine.bm25_rescue',true)&&$bm25&&count(array_unique($tokens))>=2&&!array_intersect($tokens,['nao','sem','nem','nunca','jamais'])){
   $top=$bm25[0];$next=$bm25[1]['score']??0.0;$leader=$first['id']??null;
   $article=$byId[$top['article_id']]??null;
   if($article&&count($top['matched'])>=2&&$top['coverage']>=0.999&&$top['score']>=$next*max(1.0,(float)config('nera-engine.bm25_margin',1.25))&&($leader===null||(int)$leader===(int)$top['article_id'])&&!$conflict((int)$top['article_id'])&&trim((string)$article->answer)!==''){
    $result['status']='answered';$result['reason']='accepted_bm25';$result['answer']=$article->answer;$result['article_id']=$article->id;
    $result['suggestions']=array_values(array_filter($result['suggestions'],fn($r)=>(int)$r['article_id']!==(int)$article->id));
   }
  }
  // Assunto solto (uma única palavra de conteúdo, ex.: "imóvel"): em vez de "não encontrei", oferece os artigos do assunto.
  if($result['status']!=='answered'&&!$hasNegation){
   $single=Concepts::of(array_values($topicTokens),false,$ignore,$aliases);
   if(count($single)===1&&!str_starts_with($single[0],'g:')){
    $topic=[];
    foreach($byId as $aid=>$art){
     $best=null;
     foreach(array_merge([$art->title],$art->questions->pluck('text')->all()) as $label){
      if(in_array($single[0],Concepts::of($this->processor->process($label,$product)['kept'],false,$ignore,$aliases),true)){if($best===null||($label===$art->title&&$best!==$art->title)||(($best!==$art->title)&&mb_strlen($label)<mb_strlen($best)))$best=$label;if($label===$art->title)break;}
     }
     if($best!==null)$topic[]=['article_id'=>(int)$aid,'question'=>$best];
    }
    usort($topic,fn($a,$b)=>(mb_strlen($a['question'])<=>mb_strlen($b['question']))?:($a['article_id']<=>$b['article_id']));
    if($topic){$result['status']='uncertain';$result['reason']='topic';$result['suggestions']=array_slice($topic,0,5);}
   }
  }
  // Depois de uma resposta clara, só sugere o que compartilha o assunto (substantivo) da pergunta.
  if($result['status']==='answered'&&$result['suggestions']){
   $nounQ=array_values(array_filter($queryConcepts,fn($c)=>!str_starts_with($c,'g:')));
   $result['suggestions']=array_values(array_filter($result['suggestions'],fn($r)=>(bool)array_intersect(Concepts::of($this->processor->process((string)($r['question']??''),$product)['kept'],false,$ignore,$aliases),$nounQ)));
  }
  // Proposta para o aprendizado (não altera a decisão): artigo que cobre claramente a pergunta, sem empate.
  $result['proposal']=null;
  if($result['status']!=='answered'&&$qOverlap){
   $ranking=$qOverlap;arsort($ranking);$rankIds=array_keys($ranking);$best=$ranking[$rankIds[0]];
   if($best>=2&&!(isset($rankIds[1])&&$ranking[$rankIds[1]]===$best)){
    $result['proposal']=['article_id'=>(int)$rankIds[0],'overlap'=>$best,'bm25'=>isset($bm25[0])&&(int)$bm25[0]['article_id']===(int)$rankIds[0]];
   }
  }
  return $result;
 }
}
