<?php
namespace Tests\Feature;
use App\Services\Knowledge\ContextualKnowledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ContextualKnowledgeMultidomainTest extends TestCase {
 use RefreshDatabase;
 private function article(string $domain,string $title): array {
  $p=DB::table('products')->insertGetId(['name'=>$domain,'slug'=>$domain]);
  $m=DB::table('product_modules')->insertGetId(['product_id'=>$p,'name'=>'Principal']);
  $c=DB::table('knowledge_categories')->insertGetId(['product_module_id'=>$m,'name'=>'Ajuda']);
  $a=DB::table('knowledge_articles')->insertGetId(['knowledge_category_id'=>$c,'title'=>$title,'answer'=>'Procedimento documentado '.$domain,'status'=>'published']);
  return [$p,$m,$a];
 }
 public function test_multidomain_isolation_and_partial_coverage(): void {
  foreach(['financeiro'=>'emitir boleto','educacao'=>'registrar matricula','estoque'=>'contar mercadoria'] as $domain=>$title){
   [$p,$m,$a]=$this->article($domain,$title);
   $r=app(ContextualKnowledge::class)->resolve($title.'; assunto inexistente',$p,$m,null,null);
   $this->assertSame([$a],array_column($r['sources'],'article_id'));
   $this->assertSame(['assunto inexistente'],$r['missing']);
   $this->assertSame(hash('sha256','Procedimento documentado '.$domain),$r['sources'][0]['answer_hash']);
  }
 }
}
