<?php
namespace App\Services\Learning;

use App\Models\KnowledgeArticle;
use App\Services\Knowledge\KnowledgeEngine;
use App\Services\NLP\TextProcessor;
use Illuminate\Support\Facades\DB;

class AutomaticLearner
{
    public function run(bool $apply): array
    {
        $stats = ['examined'=>0,'eligible'=>0,'applied'=>0];
        if (!config('nera-learning.enabled') || ($apply && !config('nera-learning.automatic_enabled'))) return $stats;
        $ids = DB::table('learning_suggestions')->where('status','pending')->where('type','alternative')->where('installations','>=',5)->orderByDesc('installations')->orderBy('id')->limit(20)->pluck('id');
        foreach ($ids as $id) {
            if ($stats['eligible'] >= 3) break;
            $stats['examined']++;
            $eligible = DB::transaction(function () use ($id,$apply) {
                $s = DB::table('learning_suggestions')->where('id',$id)->lockForUpdate()->first();
                if (!$s || $s->status !== 'pending' || $s->type !== 'alternative' || !$s->version || !$s->article_id) return false;
                $a = KnowledgeArticle::lockForUpdate()->find($s->article_id);
                if (!$a || $a->status !== 'published' || $a->version !== $s->version || !$a->answer) return false;
                $a->load('category.module','questions');
                if ((int)$a->category->module->product_id !== (int)$s->product_id || ($s->module_id !== null && (int)$a->category->product_module_id !== (int)$s->module_id) || $a->questions->count() >= 100) return false;
                $payload = json_decode($s->payload,true,512,JSON_THROW_ON_ERROR);
                $text = $payload['variants'][0] ?? '';
                if (!is_string($text) || !preg_match('/^[a-z ]{5,190}$/D',$text)) return false;
                $processor = app(TextProcessor::class);
                $tokens = $processor->process($text,(int)$s->product_id)['kept'];
                if (count(array_unique($tokens)) < 2 || array_intersect($tokens,['nao','sem','nem','nunca','jamais','senha','token','cpf','cnpj','password'])) return false;
                // Only reorder/rephrase already known vocabulary with identical ordered canonical tokens.
                $known = false;
                foreach (array_merge([$a->title],$a->questions->pluck('text')->all()) as $label) {
                    $n = $processor->process($label,(int)$s->product_id);
                    if ($n['normalized'] === $text) return false;
                    if ($n['kept'] === $tokens) $known = true;
                }
                if (!$known) return false;
                $result = app(KnowledgeEngine::class)->search($text,(int)$s->product_id,$s->module_id === null ? null : (int)$s->module_id,$s->version);
                if ($result['status'] !== 'answered' || (int)$result['article_id'] !== (int)$a->id || $result['truncated'] || ($result['candidates'][0]['score'] ?? 0) < 0.99 || (isset($result['candidates'][1]) && $result['candidates'][0]['score']-$result['candidates'][1]['score'] < 0.20)) return false;
                $rows = DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')->join('installations as i','i.id','=','c.installation_id')->where('i.is_active',true)->where('i.product_id',$s->product_id)->where('m.learning_product_id',$s->product_id)->where('m.learning_module_id',$s->module_id)->where('m.learning_version',$s->version)->where('m.article_id',$a->id)->where('m.created_at','>=',now()->subDays(30))->whereNotNull('m.learning_feedback_at')->whereNotNull('m.helpful')->orderByDesc('m.learning_feedback_at')->limit(501)->get(['m.question','m.answer','m.helpful','m.status','m.learning_score','m.learning_margin','m.learning_truncated','c.installation_id']);
                if ($rows->count()>500) return false;
                $sites=[];
                foreach ($rows as $r) {
                    if ($processor->process($r->question,(int)$s->product_id)['normalized'] !== $text) continue;
                    if (!(bool)$r->helpful) return false;
                    if ($r->answer === $a->answer && $r->status === 'answered' && $r->learning_truncated !== null && !$r->learning_truncated && (float)$r->learning_score >= 0.99 && ($r->learning_margin === null || (float)$r->learning_margin >= 0.20)) $sites[$r->installation_id]=true;
                }
                if (count($sites)<5) return false;
                if (!$apply) return true;
                $q=$a->questions()->create(['text'=>$text]);
                $revision=$a->revisions()->create(['user_id'=>null,'snapshot'=>$a->load('questions','keywords','tags')->toArray()]);
                $snapshot=['type'=>'alternative','source'=>'automatic','article'=>$a->id,'question'=>$q->id,'text'=>$text,'revision'=>$revision->id,'installations'=>count($sites),'context'=>['product'=>$s->product_id,'module'=>$s->module_id,'version'=>$s->version]];
                DB::table('learning_revisions')->insert(['suggestion_id'=>$id,'user_id'=>null,'action'=>'approve','snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
                DB::table('learning_suggestions')->where('id',$id)->update(['status'=>'applied','updated_at'=>now()]);
                return true;
            });
            if ($eligible) { $stats['eligible']++; if ($apply) $stats['applied']++; }
        }
        return $stats;
    }
}
