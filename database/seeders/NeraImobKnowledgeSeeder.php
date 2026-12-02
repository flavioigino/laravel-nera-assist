<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\KnowledgeArticle;

class NeraImobKnowledgeSeeder extends Seeder
{
    private function norm(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($s, 'pt')))); }
    private function ensure(string $table, array $key, array $extra = []): int {
        $id = DB::table($table)->where($key)->value('id');
        return $id ? (int)$id : DB::table($table)->insertGetId($key + $extra + ['created_at'=>now(),'updated_at'=>now()]);
    }
    public function run(): void {
        $rows = json_decode(file_get_contents(__DIR__.'/nera-imob-knowledge.json'), true, 512, JSON_THROW_ON_ERROR);
        $counts = DB::transaction(function () use ($rows) {
            $products = DB::table('products')->lockForUpdate()->get()->filter(fn($p)=>in_array($this->norm($p->name), ['nera imob','neraimob']) || in_array($this->norm($p->slug), ['nera imob','neraimob']));
            if ($products->count()>1) throw new \RuntimeException('Mais de um produto Nera Imob encontrado; resolva a ambiguidade antes de importar.');
            $product = $products->first()?->id ?? $this->ensure('products',['slug'=>'nera-imob'],['name'=>'Nera Imob']);
            $existing = DB::table('knowledge_articles as a')->join('knowledge_categories as c','c.id','=','a.knowledge_category_id')->join('product_modules as m','m.id','=','c.product_module_id')->where('m.product_id',$product)->where(fn($q)=>$q->where('a.version','1')->orWhereNull('a.version'))->select('a.id','a.title')->get();
            $seen=[]; foreach($existing as $a) $seen[$this->titleKey($a->title)]=true;
            $counts=['published'=>0,'draft'=>0,'preserved'=>0,'nlp'=>0];
            $vocab=[];
            foreach($rows as $r){
                $key=$this->titleKey($r['title']);
                foreach(explode(' ',$key) as $word) if(strlen($word)>2 && !in_array($word,['como','uma','meu','quem','pode','com','dos','das','para'])) $vocab[$word]='';
                if(isset($seen[$key])){ $counts['preserved']++; continue; }
                $module=$this->ensure('product_modules',['product_id'=>$product,'name'=>$r['module']]);
                $category=$this->ensure('knowledge_categories',['product_module_id'=>$module,'name'=>$r['category']]);
                $article=KnowledgeArticle::create(['knowledge_category_id'=>$category,'title'=>$r['title'],'answer'=>$r['answer'],'status'=>$r['status'],'priority'=>0,'version'=>'1','user_id'=>null]);
                $article->questions()->createMany(array_map(fn($q)=>['text'=>$q],array_unique($r['questions'])));
                $article->keywords()->createMany(array_map(fn($w)=>['text'=>$w],array_unique(explode(' ',$key))));
                $tags=[]; foreach(array_unique([$r['module'],$r['category'],explode(' ',$key)[0]]) as $tag) $tags[]=$this->ensure('knowledge_tags',['name'=>$tag]);
                $article->tags()->sync($tags);
                $article->revisions()->create(['user_id'=>null,'snapshot'=>$article->load('questions','keywords','tags')->toArray()]);
                $seen[$key]=true; $counts[$r['status']]++;
            }
            $sets=['vocabulary'=>$vocab,'synonyms'=>['clonar'=>'duplicar','copiar'=>'duplicar','replicar'=>'duplicar','inserir'=>'cadastrar','deletar'=>'excluir'],'dictionary_entries'=>['lead'=>'Contato comercial acompanhado no CRM.','kanban'=>'Quadro de acompanhamento de leads por etapas.','ofx'=>'Formato de arquivo de extrato utilizado na conciliação.','dre'=>'Demonstração do resultado do exercício.','repasse'=>'Transferência de valores vinculada à locação.','creci'=>'Registro profissional no Conselho Regional de Corretores de Imóveis.'],'stop_words'=>array_fill_keys(['gostaria','preciso','quero','poderia'],''),'abbreviations'=>['qdo'=>'quando','qto'=>'quanto','cond'=>'condominio'],'spelling_corrections'=>['imovle'=>'imovel','usuairo'=>'usuario','duplciar'=>'duplicar','contrto'=>'contrato','condomino'=>'condominio'],'intents'=>['duplicar imovel'=>'Duplicar imóvel','cadastrar usuario'=>'Cadastrar usuário','cadastrar lead'=>'Cadastrar lead','cadastrar cidade'=>'Cadastrar cidade','cadastrar bairro'=>'Cadastrar bairro','consultar dre'=>'Consultar DRE'],'intent_patterns'=>['duplicar imovel'=>'duplicar imovel','cadastrar usuario'=>'cadastrar usuario','cadastrar lead'=>'cadastrar lead','cadastrar cidade'=>'cadastrar cidade','cadastrar bairro'=>'cadastrar bairro','consultar dre'=>'consultar dre']];
            foreach($sets as $table=>$rules) foreach($rules as $term=>$value){
                // Preserve existing global and product-specific rules, including disabled ones.
                if(DB::table($table)->where('term',$term)->where(fn($q)=>$q->whereNull('product_id')->orWhere('product_id',$product))->exists()) continue;
                $this->ensure($table,['product_id'=>$product,'term'=>$term],['value'=>$value,'is_active'=>true]); $counts['nlp']++;
            }
            return $counts;
        });
        $this->command?->info(json_encode($counts,JSON_UNESCAPED_UNICODE));
    }
    private function titleKey(string $title): string {
        $words=explode(' ',$this->norm($title));
        $words=array_map(fn($w)=>match($w){'clonar','copiar','replicar'=>'duplicar','criar','inserir','adicionar'=>'cadastrar',default=>$w},$words);
        return implode(' ',array_filter($words,fn($w)=>!in_array($w,['como','um','uma','o','a','de','do','da','novo','nova',''] )));
    }
}
