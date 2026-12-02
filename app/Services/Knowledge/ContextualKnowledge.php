<?php
namespace App\Services\Knowledge;
use App\Services\NLP\TextProcessor;

/** Extractive composition: every block is backed by a currently published article. */
class ContextualKnowledge {
 public function __construct(private TextProcessor $processor, private KnowledgeEngine $engine, private ConversationGuide $guide) {}
 public static function parts(string $question): array {
  return array_values(array_filter(array_map('trim',preg_split('/\?\s*|;\s*|\s+e\s+(?=(?:como|onde|quem|quais|qual|quando|por que)\b)/iu',$question)?:[]),fn($v)=>$v!==''));
 }
 public static function referential(string $normalized): bool {
  return (bool)preg_match('/\b(isso|isto|esse|essa|desse|dessa|dele|dela|nesse|nessa|aquilo|anterior)\b/',$normalized);
 }
 public function resolve(string $question,int $product,?int $module,?string $version,?string $topic,array $memory=[]): array {
  $nlp=$this->processor->process($question,$product);
  $parts=self::parts($question);$sources=[];$documents=[];$missing=[];$blocks=[];$seen=[];$paragraphs=[];$suggestions=[];$decisions=[];$ambiguities=[];
  $scope=$this->guide->scope($product,$module,$version);
  $topics=[];foreach(array_slice($memory,0,32) as $id){$a=(clone $scope)->find($id);if($a)$topics[$a->id]=$a->title;}
  if($topic!==null&&!in_array($topic,$topics,true))array_unshift($topics,$topic);
  foreach($parts as $i=>$part){
   if($i>=8){$missing[]=$part;$decisions[]=['part'=>$part,'reason'=>'limit'];continue;}
   $p=$this->processor->process($part,$product);$query=$part;$r=$this->engine->search($query,$product,$module,$version);$mode='direct';
   if(self::referential($p['normalized'])){
    if(count($topics)>=1 && ($topic!==null || count($topics)===1)){$query=preg_replace('/\b(isso|isto|esse|essa|desse|dessa|dele|dela|nesse|nessa|aquilo|anterior)\b/','',$p['normalized']).' '.reset($topics);$r=$this->engine->search($query,$product,$module,$version);$mode='context';}
    else {$r['status']='uncertain';$r['reason']='ambiguous_reference';foreach($topics as $id=>$title)if(is_int($id)&&$id>0)$suggestions[$id]=['article_id'=>$id,'question'=>$title];}
   }
   foreach($r['suggestions']??[] as $s)$suggestions[$s['article_id']]=$s;
   $decision=['part'=>$part,'query'=>$query,'mode'=>$mode,'status'=>$r['status'],'reason'=>$r['reason']??null,'candidates'=>$r['candidates']??[],'truncated'=>$r['truncated']??false,'intents'=>array_keys($p['matches'])];
   $a=$r['status']==='answered'?(clone $scope)->find($r['article_id']):null;
   if(!$a||trim((string)$a->answer)===''||$a->answer!==$r['answer']){
    $missing[]=$part;if($r['status']==='uncertain')$ambiguities[]=$part;
    $decision['status']='unresolved';$decision['reason']=$decision['reason']??'source_validation';$decisions[]=$decision;continue;
   }
   $id=$a->id;$decision['article_id']=$id;$decisions[]=$decision;
   if(isset($seen[$id]))continue;$seen[$id]=true;
   $sources[]=['article_id'=>$id,'title'=>$a->title,'score'=>$r['candidates'][0]['score']??null,'version'=>$a->version,'answer_hash'=>hash('sha256',$a->answer)];
   $documents[]=['id'=>$id,'answer'=>$a->answer];
    $unique=[];foreach(preg_split('/\R{2,}/u',$a->answer) as $paragraph){$key=hash('sha256',trim($paragraph));if(!isset($paragraphs[$key])){$paragraphs[$key]=true;$unique[]=$paragraph;}}
   if($unique)$blocks[]='**'.$a->title."**\n".implode("\n\n",$unique);
  }
  foreach($seen as $id=>$_)unset($suggestions[$id]);
   $conflicts=SemanticEvidence::conflicts($documents);
  if($conflicts){$blocks=['Encontrei orientações incompatíveis na documentação. Não é seguro indicar uma regra única.'];foreach($conflicts as $conflict)$blocks[]=implode("\n",$conflict['claims']);}
  return ['conflicts'=>$conflicts,'sources'=>$sources,'missing'=>$missing,'ambiguities'=>$ambiguities,'blocks'=>$blocks,'suggestions'=>array_slice(array_values($suggestions),0,5),'terms'=>$nlp['kept'],'intents'=>array_keys($nlp['matches']),'known'=>$nlp['known'],'definitions'=>$nlp['definitions'],'decisions'=>$decisions,'consistency'=>$conflicts?'conflict_detected':'no_detected_conflict'];
 }
}
