<?php

namespace Tests\Feature;

use App\Services\Search\Bm25Indexer;
use App\Services\Search\Bm25Searcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Bm25SearchTest extends TestCase
{
    use RefreshDatabase;

    private int $category;

    private function setUpScope(): void
    {
        $p = DB::table('products')->insertGetId(['name' => 'Imob', 'slug' => 'imob']);
        $m = DB::table('product_modules')->insertGetId(['product_id' => $p, 'name' => 'Principal']);
        $this->category = DB::table('knowledge_categories')->insertGetId(['product_module_id' => $m, 'name' => 'Ajuda']);
    }

    private function article(string $title, string $answer, string $status = 'published'): int
    {
        return DB::table('knowledge_articles')->insertGetId([
            'knowledge_category_id' => $this->category, 'title' => $title, 'answer' => $answer, 'status' => $status,
        ]);
    }

    private function fixtures(): array
    {
        $this->setUpScope();

        return [
            'imovel' => $this->article('Como cadastrar um imovel', 'Acesse Imoveis, clique em Novo imovel e informe proprietario e cidade.'),
            'contrato' => $this->article('Como excluir um contrato', 'Abra Contratos, localize o registro e clique em Excluir.'),
            'boleto' => $this->article('Como emitir boleto', 'Em Financeiro, escolha a parcela e gere o boleto bancario.'),
        ];
    }

    public function test_best_article_ranks_first_with_full_coverage(): void
    {
        $ids = $this->fixtures();
        $hits = app(Bm25Searcher::class)->search(['cadastrar', 'imovel'], array_values($ids));

        $this->assertSame($ids['imovel'], $hits[0]['article_id']);
        $this->assertEqualsWithDelta(1.0, $hits[0]['coverage'], 0.0001);
    }

    public function test_stemming_matches_plural_and_verb_forms(): void
    {
        $ids = $this->fixtures();
        $hits = app(Bm25Searcher::class)->search(['cadastro', 'imoveis'], array_values($ids));

        $this->assertSame($ids['imovel'], $hits[0]['article_id']);
    }

    public function test_unknown_terms_lower_coverage(): void
    {
        $ids = $this->fixtures();
        $hits = app(Bm25Searcher::class)->search(['cadastrar', 'xablau'], array_values($ids));

        $this->assertSame($ids['imovel'], $hits[0]['article_id']);
        $this->assertLessThan(0.75, $hits[0]['coverage']);
    }

    public function test_scope_is_respected(): void
    {
        $ids = $this->fixtures();
        $hits = app(Bm25Searcher::class)->search(['cadastrar', 'imovel'], [$ids['contrato'], $ids['boleto']]);

        $this->assertNotContains($ids['imovel'], array_column($hits, 'article_id'));
    }

    public function test_no_match_returns_empty(): void
    {
        $ids = $this->fixtures();

        $this->assertSame([], app(Bm25Searcher::class)->search(['xablau'], array_values($ids)));
        $this->assertSame([], app(Bm25Searcher::class)->search([], array_values($ids)));
    }

    public function test_only_published_articles_are_indexed(): void
    {
        $this->setUpScope();
        $draft = $this->article('Rascunho de imovel', 'Texto de imovel', 'draft');

        $this->assertFalse(app(Bm25Indexer::class)->index($draft));
        $this->assertSame([], app(Bm25Searcher::class)->search(['imovel'], [$draft]));
    }

    public function test_rebuild_reindexes_changes_and_removes_unpublished(): void
    {
        $ids = $this->fixtures();
        $indexer = app(Bm25Indexer::class);

        $first = $indexer->rebuild();
        $this->assertSame(3, $first['indexed']);
        $this->assertSame(3, $indexer->rebuild()['skipped']);

        DB::table('knowledge_articles')->where('id', $ids['boleto'])->update(['answer' => 'Agora emita a fatura pelo menu Cobranca.']);
        $this->assertSame(1, $indexer->rebuild()['indexed']);
        $hits = app(Bm25Searcher::class)->search(['fatura'], array_values($ids));
        $this->assertSame($ids['boleto'], $hits[0]['article_id']);

        DB::table('knowledge_articles')->where('id', $ids['contrato'])->update(['status' => 'archived']);
        $this->assertSame(1, $indexer->rebuild()['removed']);
        $this->assertSame(0, DB::table('nera_index_docs')->where('article_id', $ids['contrato'])->count());
    }

    public function test_exact_title_phrase_outranks_generic_mentions(): void
    {
        $this->setUpScope();
        $target = $this->article('Como duplicar um imovel', 'Use Clonar na listagem.');
        $other = $this->article('Como cadastrar um imovel', 'Depois de salvar, voce pode duplicar o imovel se precisar.');

        $hits = app(Bm25Searcher::class)->search(['duplicar', 'imovel'], [$target, $other]);

        $this->assertSame($target, $hits[0]['article_id']);
    }
}
