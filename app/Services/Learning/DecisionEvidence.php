<?php
namespace App\Services\Learning;
class DecisionEvidence {
 public function capture(array $result,int $product,?int $module,?string $version): array {
  $c=array_map(fn($r)=>['id'=>(int)$r['id'],'score'=>(float)$r['score']],array_slice($result['candidates']??[],0,5));
  return ['learning_product_id'=>$product,'learning_module_id'=>$module,'learning_version'=>$version,'learning_score'=>$c[0]['score']??null,'learning_margin'=>isset($c[1])?max(0,$c[0]['score']-$c[1]['score']):null,'learning_candidates'=>json_encode($c,JSON_THROW_ON_ERROR),'learning_truncated'=>(bool)($result['truncated']??false),'learning_captured_at'=>now()];
 }
}
