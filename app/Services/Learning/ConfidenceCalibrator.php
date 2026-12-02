<?php
namespace App\Services\Learning;

use Illuminate\Support\Facades\DB;

class ConfidenceCalibrator
{
    public static function key(int $product, ?int $module, ?string $version, int $article, string $answer): string
    {
        return hash('sha256', json_encode([$product,$module,$version,$article,hash('sha256',$answer)], JSON_THROW_ON_ERROR));
    }

    public static function penalty(int $installations, int $negative): float
    {
        return $installations >= 5 && $negative >= 3 && $negative / $installations >= 0.4 ? 0.05 : 0.0;
    }

    public function rebuild(bool $persist): array
    {
        $rows = DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')
            ->join('installations as i','i.id','=','c.installation_id')->where('i.is_active',true)
            ->whereColumn('i.product_id','m.learning_product_id')->where('m.status','answered')
            ->whereNotNull('m.learning_captured_at')->whereNotNull('m.learning_feedback_at')
            ->whereNotNull('m.helpful')->whereNotNull('m.article_id')->whereNotNull('m.answer')
            ->where('m.learning_truncated',false)->where('m.created_at','>=',now()->subDays(30))
            ->orderByDesc('m.learning_feedback_at')->orderBy('m.id')->limit(2000)
            ->get(['m.learning_product_id','m.learning_module_id','m.learning_version','m.article_id','m.answer','m.helpful','c.installation_id']);
        $groups=[];
        foreach ($rows as $r) {
            $key=self::key((int)$r->learning_product_id,$r->learning_module_id===null?null:(int)$r->learning_module_id,$r->learning_version,(int)$r->article_id,$r->answer);
            $groups[$key][$r->installation_id] ??= (bool)$r->helpful;
        }
        $profiles=[];
        foreach ($groups as $key=>$votes) {
            $n=count($votes); $negative=count(array_filter($votes,fn($v)=>!$v));
            $penalty=self::penalty($n,$negative);
            if ($penalty>0) $profiles[]=['scope_key'=>$key,'installations'=>$n,'negative'=>$negative,'penalty'=>$penalty,'expires_at'=>now()->addDays(7)];
        }
        if ($persist) DB::transaction(function() use ($profiles) {
            DB::table('learning_confidence')->delete();
            foreach(array_chunk($profiles,100) as $chunk) DB::table('learning_confidence')->insert($chunk);
        });
        return ['messages'=>$rows->count(),'contexts'=>count($groups),'penalized'=>count($profiles)];
    }

    public function adjustment(int $product, ?int $module, ?string $version, int $article, string $answer): float
    {
        if (!config('nera-learning.enabled') || !config('nera-learning.adaptive_enabled',false)) return 0.0;
        return max(0,min(0.05,(float)DB::table('learning_confidence')->where('scope_key',self::key($product,$module,$version,$article,$answer))->where('expires_at','>',now())->value('penalty')));
    }
}
