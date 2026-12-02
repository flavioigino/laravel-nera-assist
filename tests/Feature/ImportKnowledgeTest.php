<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $title, string $topic, array $overrides = []): array
    {
        return $overrides + [
            'title' => $title,
            'answer' => "1. Acesse o menu {$topic}.\n2. Clique em Novo.\n3. Preencha os campos e clique em Salvar.",
            'questions' => ["Como usar {$topic}?", "Onde fica {$topic}?", "Quero abrir {$topic}", "Preciso de ajuda com {$topic}", "Passo a passo de {$topic}", "Tutorial de {$topic}"],
            'keywords' => ["{$topic} um", "{$topic} dois", "{$topic} tres", "{$topic} quatro"],
            'tags' => ['Teste'],
        ];
    }

    private function dir(array $articles): string
    {
        $dir = storage_path('framework/testing/kb-' . uniqid());
        mkdir($dir, 0777, true);
        file_put_contents($dir . '/01-teste.json', json_encode(['module' => 'Teste', 'categories' => [['name' => 'Geral', 'articles' => $articles]]], JSON_UNESCAPED_UNICODE));

        return $dir;
    }

    public function test_imports_a_product_knowledge_base_and_indexes_it(): void
    {
        $dir = $this->dir([$this->article('Como usar alfa', 'alfa'), $this->article('Como usar beta', 'beta')]);

        $this->artisan('nera:kb:import', ['--path' => $dir, '--product' => 'produto-kb', '--fresh' => true, '--force' => true])->assertExitCode(0);

        $product = DB::table('products')->where('slug', 'produto-kb')->first();
        $this->assertNotNull($product);
        $this->assertSame(2, DB::table('knowledge_articles')->where('status', 'published')->count());
        $this->assertSame(12, DB::table('knowledge_questions')->count());
        $this->assertSame(8, DB::table('knowledge_keywords')->count());
        $this->assertSame(2, DB::table('nera_index_docs')->count());
    }

    public function test_equivalent_questions_in_different_articles_block_the_import(): void
    {
        $a = $this->article('Como usar alfa', 'alfa');
        $b = $this->article('Como usar beta', 'beta');
        $b['questions'][0] = 'Como usar alfa?';
        $dir = $this->dir([$a, $b]);

        $this->artisan('nera:kb:import', ['--path' => $dir, '--product' => 'produto-kb', '--force' => true])->assertExitCode(1);

        $this->assertSame(0, DB::table('knowledge_articles')->count());
    }

    public function test_invalid_articles_are_reported_and_nothing_is_written(): void
    {
        $dir = $this->dir([$this->article('Curto', 'gama', ['answer' => 'curto', 'questions' => ['uma só pergunta']])]);

        $this->artisan('nera:kb:import', ['--path' => $dir, '--product' => 'produto-kb', '--force' => true])->assertExitCode(1);

        $this->assertSame(0, DB::table('knowledge_articles')->count());
        $this->assertNull(DB::table('products')->where('slug', 'produto-kb')->first());
    }

    public function test_dry_run_validates_without_writing(): void
    {
        $dir = $this->dir([$this->article('Como usar alfa', 'alfa')]);

        $this->artisan('nera:kb:import', ['--path' => $dir, '--product' => 'produto-kb', '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, DB::table('knowledge_articles')->count());
        $this->assertNull(DB::table('products')->where('slug', 'produto-kb')->first());
    }

    public function test_fresh_replaces_only_the_selected_product(): void
    {
        $other = DB::table('products')->insertGetId(['name' => 'Outro', 'slug' => 'outro']);
        $module = DB::table('product_modules')->insertGetId(['product_id' => $other, 'name' => 'Geral']);
        $category = DB::table('knowledge_categories')->insertGetId(['product_module_id' => $module, 'name' => 'Geral']);
        DB::table('knowledge_articles')->insert(['knowledge_category_id' => $category, 'title' => 'Artigo de outro produto', 'answer' => 'Texto', 'status' => 'published']);

        $first = $this->dir([$this->article('Como usar alfa', 'alfa')]);
        $second = $this->dir([$this->article('Como usar beta', 'beta')]);
        $this->artisan('nera:kb:import', ['--path' => $first, '--product' => 'produto-kb', '--fresh' => true, '--force' => true])->assertExitCode(0);
        $this->artisan('nera:kb:import', ['--path' => $second, '--product' => 'produto-kb', '--fresh' => true, '--force' => true])->assertExitCode(0);

        $titles = DB::table('knowledge_articles')->pluck('title')->all();
        sort($titles);
        $this->assertSame(['Artigo de outro produto', 'Como usar beta'], $titles);
    }

    public function test_the_shipped_nera_imob_knowledge_files_are_valid(): void
    {
        $this->artisan('nera:kb:import', ['--dry-run' => true])->assertExitCode(0);
    }
}
