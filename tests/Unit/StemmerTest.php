<?php

namespace Tests\Unit;

use App\Services\Search\Stemmer;
use PHPUnit\Framework\TestCase;

class StemmerTest extends TestCase
{
    public function test_verb_and_noun_forms_share_a_stem(): void
    {
        $this->assertSame(Stemmer::stem('cadastrar'), Stemmer::stem('cadastro'));
        $this->assertSame(Stemmer::stem('cadastrar'), Stemmer::stem('cadastrado'));
        $this->assertSame(Stemmer::stem('contratos'), Stemmer::stem('contrato'));
    }

    public function test_plurals_are_normalized(): void
    {
        $this->assertSame('imovel', Stemmer::stem('imoveis'));
        $this->assertSame(Stemmer::stem('usuarios'), Stemmer::stem('usuario'));
        $this->assertSame('acao', Stemmer::stem('acoes'));
        $this->assertSame('lead', Stemmer::stem('leads'));
    }

    public function test_short_words_numbers_and_negations_are_untouched(): void
    {
        foreach (['nao', 'sem', 'nem', '2024', 'id'] as $token) {
            $this->assertSame($token, Stemmer::stem($token));
        }
        $this->assertSame('status', Stemmer::stem('status'));
    }

    public function test_different_concepts_stay_different(): void
    {
        $this->assertNotSame(Stemmer::stem('contrato'), Stemmer::stem('contrario'));
        $this->assertNotSame(Stemmer::stem('cadastrar'), Stemmer::stem('excluir'));
    }
}
