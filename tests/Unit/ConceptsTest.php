<?php

namespace Tests\Unit;

use App\Services\Search\Concepts;
use PHPUnit\Framework\TestCase;

class ConceptsTest extends TestCase
{
    public function test_conjugations_and_synonyms_share_a_concept(): void
    {
        $this->assertContains('g:cadastrar', Concepts::of(['adiciono']));
        $this->assertContains('g:cadastrar', Concepts::of(['colocar']));
        $this->assertContains('g:cadastrar', Concepts::of(['cadastro']));
        $this->assertContains('g:excluir', Concepts::of(['apagar']));
        $this->assertContains('g:editar', Concepts::of(['altero']));
        $this->assertContains('g:duplicar', Concepts::of(['copiar']));
    }

    public function test_filler_words_and_negations_are_dropped(): void
    {
        $this->assertSame([], Concepts::of(['como', 'quero', 'um', 'sistema', 'nao']));
    }

    public function test_plain_nouns_use_their_stem(): void
    {
        $this->assertSame(Concepts::of(['imovel']), Concepts::of(['imoveis']));
        $this->assertNotSame(Concepts::of(['imovel']), Concepts::of(['contrato']));
    }

    public function test_ambiguous_word_expands_only_for_questions(): void
    {
        $this->assertContains('g:editar', Concepts::of(['mexer'], true));
        $this->assertContains('g:gerenciar', Concepts::of(['mexer'], true));
        $this->assertCount(1, Concepts::of(['mexer'], false));
    }

    public function test_model_and_contract_are_the_same_concept_and_usage_verbs_are_ignored(): void
    {
        // "modelo" = "contrato" é vocabulário do produto (products.nlp_settings), passado como alias.
        $this->assertSame(Concepts::of(['modelo'], false, [], ['modelo' => 'contrato']), Concepts::of(['contrato']));
        $this->assertNotSame(Concepts::of(['modelo']), Concepts::of(['contrato']));
        $this->assertSame([], Concepts::of(['usar', 'utilizar', 'sao']));
        $this->assertSame(['g:consultar'], Concepts::of(['fica']));
        $this->assertSame([], Concepts::of(['imobiliario'], false, ['imobiliario']));
    }

    public function test_known_words_are_recognised(): void
    {
        $this->assertTrue(Concepts::knows('desligar'));
        $this->assertTrue(Concepts::knows('como'));
        $this->assertFalse(Concepts::knows('xablau'));
    }

    public function test_expand_returns_equivalent_words(): void
    {
        $words = Concepts::expand(['colocar']);
        $this->assertContains('registrar', $words);
        $this->assertContains('cadastrar', $words);
    }
}
