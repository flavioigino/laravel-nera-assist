<?php
namespace App\Services\Learning;
use App\Services\NLP\TextProcessor;
use Illuminate\Support\Facades\DB;
class SuggestionGenerator {
 public function __construct(private TextProcessor $processor) {}
 public static function similarity(array $a,array $b): float {
  $a=array_unique($a);$b=array_unique($b);return count($a)+count($b)?2*count(array_intersect($a,$b))/(count($a)+count($b)):0;
 }
 public function generate(int $days,int $limit,bool $persist=false): array {
  $rows=DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')->whereNotNull('m.learning_captured_at')->whereNotNull('m.learning_product_id')->where('m.created_at','>=',now()->subDays(max(1,min(90,$days))))->orderByDesc('m.created_at')->orderByDesc('m.id')->limit(max(1,min(500,$limit)))->get(['m.*','c.installation_id']);
  $groups=[];
  foreach($rows as $r){
   // Do not persist raw questions, numbers, email addresses or obvious secrets.
   if(preg_match('/[0-9@]|senha|password|token|cpf|cnpj/i',$r->question))continue;
   $n=$this->processor->process($r->question,(int)$r->learning_product_id);$tokens=array_values(array_unique($n['kept']));sort($tokens);
   if(count($tokens)<2||count($tokens)>12||array_intersect($tokens,['nao','sem','nem','nunca','jamais']))continue;
   $type=$r->helpful!==null && !(bool)$r->helpful && $r->article_id?'review':($r->status==='answered' && (bool)$r->helpful && !$r->learning_truncated && $r->article_id?'alternative':(in_array($r->status,['uncertain','unanswered'],true)?'gap':null));
   if(!$type)continue;
   $scope=[$r->learning_product_id,$r->learning_module_id,$r->learning_version,$type,$type==='gap'?null:$r->article_id];
   $key=hash('sha256',json_encode([$scope,$tokens],JSON_THROW_ON_ERROR));
   if(!isset($groups[$key]))$groups[$key]=['scope'=>$scope,'tokens'=>$tokens,'count'=>0,'sites'=>[],'variants'=>[]];
   $g=&$groups[$key];$g['count']++;$g['sites'][$r->installation_id]=true;$g['variants'][$n['normalized']]=true;unset($g);
  }
  $out=[];
  foreach($groups as $key=>$g){
   if($g['count']<2)continue;
   [$product,$module,$version,$type,$article]=$g['scope'];
   $variants=array_slice(array_keys($g['variants']),0,5);
   $out[$key]=['product_id'=>$product,'module_id'=>$module,'version'=>$version,'type'=>$type,'article_id'=>$article,'payload'=>json_encode(['terms'=>$g['tokens'],'variants'=>$variants],JSON_THROW_ON_ERROR),'occurrences'=>$g['count'],'installations'=>count($g['sites'])];
  }
  // Near matches are hypotheses only, never synonym rules. Compare bounded groups in identical scope.
  $keys=array_keys($groups);$pairs=0;
  for($i=0;$i<count($keys)&&$pairs<100;$i++)for($j=$i+1;$j<count($keys)&&$pairs<100;$j++){
   $a=$groups[$keys[$i]];$b=$groups[$keys[$j]];
   if($a['scope']!==$b['scope']||$a['scope'][3]!=='gap'||$a['count']<2||$b['count']<2)continue;
   $left=array_values(array_diff($a['tokens'],$b['tokens']));$right=array_values(array_diff($b['tokens'],$a['tokens']));
   if(count($left)!==1||count($right)!==1||self::similarity($a['tokens'],$b['tokens'])<0.66)continue;
   [$product,$module,$version]=$a['scope'];$terms=[$left[0],$right[0]];sort($terms);$key=hash('sha256',json_encode([$a['scope'],'synonym',$terms],JSON_THROW_ON_ERROR));
   $out[$key]=['product_id'=>$product,'module_id'=>$module,'version'=>$version,'type'=>'synonym','article_id'=>null,'payload'=>json_encode(['terms'=>$terms,'context'=>array_values(array_intersect($a['tokens'],$b['tokens']))],JSON_THROW_ON_ERROR),'occurrences'=>$a['count']+$b['count'],'installations'=>count($a['sites']+$b['sites'])];$pairs++;
  }
  if($persist)DB::transaction(function()use($out){foreach($out as $key=>$row){$existing=DB::table('learning_suggestions')->where('fingerprint',$key)->lockForUpdate()->first();if(!$existing){DB::table('learning_suggestions')->insertOrIgnore($row+['fingerprint'=>$key,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);}elseif($existing->status==='pending'){DB::table('learning_suggestions')->where('id',$existing->id)->update(['payload'=>$row['payload'],'occurrences'=>$row['occurrences'],'installations'=>$row['installations'],'updated_at'=>now()]);};}});
  return array_count_values(array_column($out,'type'));
 }
}
