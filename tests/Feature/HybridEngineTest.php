<?php

namespace Tests\Feature;

use App\Services\Knowledge\KnowledgeEngine;
use App\Services\Search\Spelling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HybridEngineTest extends TestCase
{
    use RefreshDatabase;

    private int $product;
    private int $category;

    private function setUpBase(array $articles): array
    {
        $this->product = DB::table('products')->insertGetId(['name' => 'Imob', 'slug' => 'imob', 'nlp_settings' => json_encode(\Database\Seeders\NeraImobProductSeeder::SETTINGS)]);
        $m = DB::table('product_modules')->insertGetId(['product_id' => $this->product, 'name' => 'Principal']);
        $this->category = DB::table('knowledge_categories')->insertGetId(['product_module_id' => $m, 'name' => 'Ajuda']);
        $ids = [];
        foreach ($articles as $key => [$title, $answer]) {
            $ids[$key] = DB::table('knowledge_articles')->insertGetId([
                'knowledge_category_id' => $this->category, 'title' => $title, 'answer' => $answer, 'status' => 'published',
            ]);
        }

        return $ids;
    }

    private function standard(): array
    {
        return $this->setUpBase([
            'imovel' => ['Como cadastrar um imovel', 'Acesse Imoveis e clique em Novo imovel.'],
            'contrato' => ['Como excluir um contrato', 'Abra Contratos e clique em Excluir.'],
            'boleto' => ['Como emitir boleto', 'Em Financeiro escolha a parcela e gere o boleto.'],
        ]);
    }

    public function test_lexical_evidence_rescues_answer_below_label_threshold(): void
    {
        $ids = $this->standard();
        // Palavras que só existem no texto da resposta, não no título: a regra por rótulo não pontua.
        $r = app(KnowledgeEngine::class)->search('clique novo imovel', $this->product);

        $this->assertSame('answered', $r['status']);
        $this->assertSame($ids['imovel'], $r['article_id']);
        $this->assertSame('accepted_bm25', $r['reason']);
    }

    public function test_typo_is_corrected_from_own_vocabulary(): void
    {
        $ids = $this->standard();
        $r = app(KnowledgeEngine::class)->search('cadsatrar imovel', $this->product);

        $this->assertSame(['cadsatrar' => 'cadastrar'], $r['corrections']);
        $this->assertSame($ids['imovel'], $r['article_id']);
    }

    public function test_exact_label_match_wins_over_near_sibling(): void
    {
        $ids = $this->setUpBase([
            'a' => ['Quais variaveis de contrato existem', 'Variaveis do contrato.'],
            'b' => ['Quais variaveis de imovel existem contrato', 'Variaveis do imovel.'],
        ]);
        $r = app(KnowledgeEngine::class)->search('Quais variaveis de contrato existem', $this->product);

        $this->assertSame('answered', $r['status']);
        $this->assertSame($ids['a'], $r['article_id']);
        $this->assertSame('accepted', $r['reason']);
    }

    public function test_paraphrase_is_answered_by_concept_containment(): void
    {
        $ids = $this->setUpBase([
            'cad' => ['Como cadastrar um imovel', 'Acesse Imoveis e clique em Novo.'],
            'edit' => ['Como editar um imovel', 'Abra o imovel e altere os dados.'],
            'quem' => ['Quem pode editar imoveis', 'Usuarios com permissao de edicao.'],
            'del' => ['Como excluir um imovel', 'Abra o imovel e clique em Excluir.'],
        ]);
        DB::table('knowledge_questions')->insert(['knowledge_article_id' => $ids['quem'], 'text' => 'Corretor pode editar imovel']);
        // Palavras-chave e tags passam por outro ramo do mesmo laco de pontuacao; precisam coexistir com a arbitragem.
        DB::table('knowledge_keywords')->insert(['knowledge_article_id' => $ids['edit'], 'text' => 'alteracao']);
        DB::table('knowledge_keywords')->insert(['knowledge_article_id' => $ids['cad'], 'text' => 'registro']);
        $engine = app(KnowledgeEngine::class);

        $r = $engine->search('quero colocar um imovel novo no sistema', $this->product);
        $this->assertSame($ids['cad'], $r['article_id']);
        $this->assertSame('accepted_concept', $r['reason']);

        $r = $engine->search('adiciono um imovel', $this->product);
        $this->assertSame($ids['cad'], $r['article_id']);

        $r = $engine->search('como remover um imovel do sistema', $this->product);
        $this->assertSame($ids['del'], $r['article_id']);

        // O rótulo mais específico (3 conceitos) vence o genérico (2).
        $r = $engine->search('o corretor consegue alterar dados de imovel', $this->product);
        $this->assertSame($ids['quem'], $r['article_id']);

        // Objeto diferente nunca é coberto: recusa.
        $r = $engine->search('como cadastrar um veiculo', $this->product);
        $this->assertNotSame('answered', $r['status']);
    }

    public function test_article_covering_more_of_the_question_blocks_a_weaker_match(): void
    {
        $ids = $this->setUpBase([
            'vars' => ['Quais variaveis de contrato existem', 'Lista de variaveis.'],
            'lote' => ['Como utilizar campos automaticos no modelo de contrato em lote', 'Use em lote.'],
        ]);
        $engine = app(KnowledgeEngine::class);

        // "lote" impede o rotulo de ser coberto, mas ele cobre mais da pergunta que o artigo de variaveis.
        $r = $engine->search('como usar variaveis automaticas no contrato', $this->product);
        $this->assertNotSame('answered', $r['status']);

        // Com um rotulo totalmente coberto e mais especifico, ele vence.
        $campos = DB::table('knowledge_articles')->insertGetId([
            'knowledge_category_id' => $this->category, 'title' => 'Como utilizar campos automaticos no contrato',
            'answer' => 'Use as chaves.', 'status' => 'published',
        ]);
        $r = $engine->search('como usar variaveis automaticas no contrato', $this->product);
        $this->assertSame($campos, $r['article_id']);
    }

    public function test_optional_context_concept_may_be_omitted(): void
    {
        $ids = $this->setUpBase([
            'ord' => ['Como ordenar clausulas do modelo de contrato', 'Arraste as clausulas.'],
            'add' => ['Como adicionar clausula ao modelo de contrato', 'Clique em adicionar.'],
        ]);
        $r = app(KnowledgeEngine::class)->search('como mudar a ordem das clausulas', $this->product);

        $this->assertSame($ids['ord'], $r['article_id']);
    }

    public function test_ambiguous_question_is_not_answered(): void
    {
        $this->setUpBase([
            'a' => ['Como cadastrar imovel', 'Acesse Imoveis.'],
            'b' => ['Como cadastrar cliente', 'Acesse Clientes.'],
        ]);
        $r = app(KnowledgeEngine::class)->search('como cadastrar', $this->product);

        $this->assertNotSame('answered', $r['status']);
    }

    public function test_help_seeking_phrase_is_not_a_negation(): void
    {
        $ids = $this->standard();
        $engine = app(KnowledgeEngine::class);

        $r = $engine->search('quero cadastrar um imovel e nao sei como fazer isso', $this->product);
        $this->assertSame($ids['imovel'], $r['article_id']);

        // Negacao real continua bloqueando.
        $r = $engine->search('nao quero cadastrar um imovel', $this->product);
        $this->assertNotSame('answered', $r['status']);
    }

    public function test_single_topic_word_offers_the_articles_of_the_topic(): void
    {
        $ids = $this->setUpBase([
            'cad' => ['Como cadastrar um imovel', 'Acesse Imoveis.'],
            'edit' => ['Como editar um imovel', 'Abra o imovel.'],
            'contrato' => ['Como excluir um contrato', 'Abra Contratos.'],
        ]);
        $r = app(KnowledgeEngine::class)->search('imovel', $this->product);

        $this->assertSame('uncertain', $r['status']);
        $this->assertSame('topic', $r['reason']);
        $suggested = array_column($r['suggestions'], 'article_id');
        $this->assertContains($ids['cad'], $suggested);
        $this->assertContains($ids['edit'], $suggested);
        $this->assertNotContains($ids['contrato'], $suggested);
    }

    public function test_suggestions_after_a_clear_answer_share_the_topic(): void
    {
        $ids = $this->setUpBase([
            'lead' => ['Como cadastrar um lead', 'Acesse Atendimento.'],
            'imovel' => ['Como cadastrar um imovel', 'Acesse Imoveis.'],
            'usuario' => ['Como cadastrar um usuario', 'Acesse Usuarios.'],
        ]);
        $r = app(KnowledgeEngine::class)->search('Como cadastrar um lead', $this->product);

        $this->assertSame($ids['lead'], $r['article_id']);
        $this->assertSame([], $r['suggestions']);
    }

    public function test_engine_keeps_working_when_the_product_settings_column_is_missing(): void
    {
        $this->standard();
        // Simula o ambiente em que a migration da coluna ainda nao foi executada.
        \Illuminate\Support\Facades\Schema::table('products', fn ($t) => $t->dropColumn('nlp_settings'));
        $ref = new \ReflectionProperty(KnowledgeEngine::class, 'hasSettingsColumn');
        $ref->setAccessible(true);
        $ref->setValue(null, null);

        $r = app(KnowledgeEngine::class)->search('Como cadastrar um imovel', $this->product);

        $this->assertSame('answered', $r['status']);
        $ref->setValue(null, null);
    }

    public function test_negation_blocks_rescue(): void
    {
        $this->standard();
        $r = app(KnowledgeEngine::class)->search('nao cadastrar imovel', $this->product);

        $this->assertNotSame('answered', $r['status']);
    }

    public function test_out_of_scope_is_refused(): void
    {
        $this->standard();
        $r = app(KnowledgeEngine::class)->search('previsao tempo hoje', $this->product);

        $this->assertSame('unanswered', $r['status']);
        $this->assertNull($r['answer']);
    }

    public function test_spelling_is_conservative(): void
    {
        $this->standard();
        app(KnowledgeEngine::class)->search('cadastrar imovel', $this->product); // garante índice
        $spelling = app(Spelling::class);

        $this->assertSame([], $spelling->correct(['imovel', 'cadastrar'])['corrections']);   // conhecidas
        $this->assertSame([], $spelling->correct(['xyzw'])['corrections']);                   // curtas
        $this->assertSame([], $spelling->correct(['astronomia'])['corrections']);             // longe de tudo
        $this->assertSame(['imovl' => 'imovel'], $spelling->correct(['imovl'])['corrections']);
        $this->assertSame(['nao', 'cadastrar'], $spelling->correct(['nao', 'cadastrar'])['tokens']);
    }
}
