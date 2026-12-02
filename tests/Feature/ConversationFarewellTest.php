<?php

namespace Tests\Feature;

use App\Services\Knowledge\ConversationGuide;
use Tests\TestCase;

class ConversationFarewellTest extends TestCase
{
    public function test_thanks_and_goodbye_phrases_are_recognised(): void
    {
        $g = app(ConversationGuide::class);

        foreach (['Obrigado', 'Muito obrigada!', 'obrigado pela ajuda', 'valeu', 'Tchau', 'até mais', 'até logo', 'brigado', 'resolveu'] as $phrase) {
            $this->assertSame('thanks', $g->intent($phrase), $phrase);
        }
        // Frases com negação ou pedido de ajuda continuam com o significado original.
        $this->assertSame('simplify', $g->intent('não resolveu'));
        $this->assertSame('search', $g->intent('obrigado mas como cadastro um imóvel'));
    }

    public function test_farewell_uses_the_name_placeholder_and_differs_for_goodbye(): void
    {
        $g = app(ConversationGuide::class);

        for ($i = 0; $i < 20; $i++) {
            $this->assertStringContainsString('{nome}', $g->farewell('obrigado'));
        }
        $byes = [];
        for ($i = 0; $i < 30; $i++) {
            $byes[] = $g->farewell('tchau');
        }
        $this->assertMatchesRegularExpression('/(Até|Tchau)/u', implode(' ', $byes));
    }
}
