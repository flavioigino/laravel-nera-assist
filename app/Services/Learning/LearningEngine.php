<?php
namespace App\Services\Learning;
use Illuminate\Support\Facades\DB;
class LearningEngine {
 public function analyze(int $days,int $limit,bool $persist=false): array {
  $days=max(1,min(90,$days)); $limit=max(1,min(2000,$limit));
  $rows=DB::table('conversation_messages')->where('created_at','>=',now()->subDays($days))->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get(['status','helpful','learning_captured_at','learning_truncated']);
  $summary=['total'=>$rows->count(),'captured'=>0,'legacy'=>0,'answered'=>0,'uncertain'=>0,'unanswered'=>0,'positive'=>0,'negative'=>0,'truncated'=>0];
  foreach($rows as $r){
   $summary[$r->learning_captured_at?'captured':'legacy']++;
   if(in_array($r->status,['answered','uncertain','unanswered'],true))$summary[$r->status]++;
   if($r->helpful!==null)$summary[(bool)$r->helpful?'positive':'negative']++;
   if($r->learning_truncated)$summary['truncated']++;
  }
  if($persist)DB::table('learning_runs')->insert(['sample_size'=>$limit,'days'=>$days,'summary'=>json_encode($summary,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
  return $summary;
 }
}
