<?php

namespace Tests\Feature;

use App\Services\Learning\GapMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GapMatcherTest extends TestCase
{
    use RefreshDatabase;

    private int $product;
    private int $installation;
    private string $conversation;
    private int $ofx;

    private function setUpBase(): void
    {
        $this->product = DB::table('products')->insertGetId(['name' => 'Imob', 'slug' => 'imob']);
        $module = DB::table('product_modules')->insertGetId(['product_id' => $this->product, 'name' => 'Principal']);
        $category = DB::table('knowledge_categories')->insertGetId(['product_module_id' => $module, 'name' => 'Ajuda']);
        $this->ofx = DB::table('knowledge_articles')->insertGetId([
            'knowledge_category_id' => $category, 'title' => 'Como importar extrato OFX', 'answer' => 'Envie o documento bancario.', 'status' => 'published',
        ]);
        DB::table('knowledge_articles')->insertGetId([
            'knowledge_category_id' => $category, 'title' => 'Como excluir um imovel', 'answer' => 'Abra o imovel e exclua.', 'status' => 'published',
        ]);
        $this->installation = DB::table('installations')->insertGetId(['product_id' => $this->product, 'name' => 'Cliente', 'token_hash' => hash('sha256', 'x')]);
        $this->conversation = (string) Str::uuid();
        DB::table('conversations')->insert(['id' => $this->conversation, 'installation_id' => $this->installation]);
    }

    private function message(string $question, string $status = 'unanswered'): void
    {
        DB::table('conversation_messages')->insert([
            'id' => (string) Str::uuid(), 'conversation_id' => $this->conversation, 'question' => $question, 'status' => $status,
            'learning_product_id' => $this->product, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_unanswered_question_is_matched_to_the_article_that_covers_it(): void
    {
        $this->setUpBase();
        $this->message('importar arquivo ofx');
        $a = app(GapMatcher::class)->analyze(30, 100);

        $this->assertSame(1, $a['stats']['with_proposal']);
        $group = array_values($a['groups'])[0];
        $this->assertSame($this->ofx, $group['article_id']);
        $this->assertTrue($group['evidence']['bm25']);
    }

    public function test_generate_persists_a_pending_alternative_for_human_review(): void
    {
        $this->setUpBase();
        $this->message('importar arquivo ofx');

        $this->assertSame(['alternative' => 1], app(GapMatcher::class)->generate(30, 100, true));
        // Reexecutar nao duplica.
        app(GapMatcher::class)->generate(30, 100, true);

        $row = DB::table('learning_suggestions')->first();
        $this->assertSame(1, DB::table('learning_suggestions')->count());
        $this->assertSame('alternative', $row->type);
        $this->assertSame('pending', $row->status);
        $this->assertSame($this->ofx, (int) $row->article_id);
        $payload = json_decode($row->payload, true);
        $this->assertSame('gap_match', $payload['source']);
        $this->assertSame(['importar arquivo ofx'], $payload['variants']);
    }

    public function test_dry_run_does_not_write(): void
    {
        $this->setUpBase();
        $this->message('importar arquivo ofx');
        app(GapMatcher::class)->generate(30, 100, false);

        $this->assertSame(0, DB::table('learning_suggestions')->count());
    }

    public function test_sensitive_out_of_scope_and_already_solved_questions_are_not_proposed(): void
    {
        $this->setUpBase();
        $this->message('importar arquivo ofx do cpf 12345678900');   // dado sensivel: ignorada
        $this->message('previsao tempo hoje');                          // sem artigo
        $this->message('como importar extrato ofx', 'uncertain');       // o motor atual ja responde

        $a = app(GapMatcher::class)->analyze(30, 100);

        $this->assertSame(1, $a['stats']['skipped']);
        $this->assertSame(1, $a['stats']['resolved']);
        $this->assertSame(1, $a['stats']['without_proposal']);
        $this->assertSame(['alternative' => 0], app(GapMatcher::class)->generate(30, 100, true));
    }

    public function test_unknown_words_are_reported(): void
    {
        $this->setUpBase();
        $this->message('quero zumbilandia agora');
        $a = app(GapMatcher::class)->analyze(30, 100);

        $this->assertArrayHasKey('zumbilandia', $a['unknown']);
    }
}
