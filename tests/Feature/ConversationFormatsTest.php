<?php

namespace Tests\Feature;

use App\Models\KnowledgeArticle;
use App\Services\Knowledge\ConversationGuide;
use Tests\TestCase;

class ConversationFormatsTest extends TestCase
{
    private function article(string $answer): KnowledgeArticle
    {
        $a = new KnowledgeArticle();
        $a->title = 'Como cadastrar um lead';
        $a->answer = $answer;
        $a->id = 99;

        return $a;
    }

    private function bodies(array $plan): array
    {
        return array_column($plan['steps'], 'body');
    }

    public function test_one_instruction_per_line_keeps_the_final_review_and_click_as_a_step(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            "Acesse a página Atendimento no menu lateral a esquerda.\n"
            . "Localize no lado direto no topo da página e clique  no botão Novo lead.\n"
            . "Preencha os campos nome; email; telefone;  bairro interesse; Como chegou até a imobiliária.\n"
            . "É importante preencher o máximo de campos e observações sobre o lead.\n"
            . "Confira os dados e clique em cadastrar lead.\n"
            . "Administradores e corretores podem cadastrar leads com o módulo CRM habilitado."
        ));
        $bodies = $this->bodies($plan);

        $this->assertCount(4, $bodies);
        $this->assertStringStartsWith('Confira os dados', $bodies[3]);
        $this->assertCount(2, $plan['notes']);
    }

    public function test_single_paragraph_is_split_into_the_same_four_steps(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            'Para cadastrar um novo lead no sistema, acesse a página Atendimento, localizada no menu lateral esquerdo. '
            . 'No canto superior direito da página, clique no botão Novo lead. '
            . 'Preencha os campos do formulário nome, e-mail, telefone, bairro de interesse e prioridade. '
            . 'Confira as informações preenchidas e clique no botão Cadastrar lead para concluir o cadastro. '
            . 'Recomenda-se preencher o máximo de campos possível. '
            . 'Administradores e corretores podem cadastrar novos leads, desde que o módulo CRM esteja habilitado.'
        ));

        $this->assertCount(4, $plan['steps']);
        $this->assertStringStartsWith('Confira as informações', $plan['steps'][3]['body']);
    }

    public function test_numbered_list_with_field_bullets_headings_and_metadata(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            "Cadastro de lead\n"
            . "Para cadastrar um novo lead no sistema, siga os passos abaixo:\n\n"
            . "1. Acesse a página Atendimento, localizada no menu lateral esquerdo.\n"
            . "2. No canto superior direito da página, clique no botão Novo lead.\n"
            . "3. Preencha os campos do formulário:\n   * Nome;\n   * E-mail;\n   * Telefone;\n"
            . "4. Confira as informações preenchidas.\n"
            . "5. Clique no botão Cadastrar lead para concluir o cadastro.\n\n"
            . "Boas práticas\nRecomenda-se registrar informações relevantes sobre o interesse do lead.\n"
            . "Permissões de acesso\nAdministradores e corretores podem cadastrar novos leads, desde que o módulo CRM esteja habilitado.\n"
            . "Perguntas relacionadas\n\n* Como cadastrar um lead?\n* Onde encontrar o botão Novo lead?\n"
            . "Palavras-chave\ncadastro de lead, cadastrar lead, novo lead"
        ));
        $bodies = $this->bodies($plan);

        $this->assertCount(5, $bodies);
        $this->assertStringStartsWith('Acesse a página', $bodies[0]);           // sem "1."
        $this->assertSame('Preencha os campos do formulário:', $bodies[2]);
        $this->assertSame(['Nome', 'E-mail', 'Telefone'], $plan['steps'][2]['items']);
        $this->assertStringStartsWith('Clique no botão Cadastrar lead', $bodies[4]);

        $notes = implode(' | ', $plan['notes']);
        $this->assertStringNotContainsString('siga os passos', $notes);
        $this->assertStringNotContainsString('Como cadastrar um lead?', $notes);
        $this->assertStringNotContainsString('cadastro de lead, cadastrar lead', $notes);
        $this->assertNotContains('Boas práticas', $plan['notes']);
        $this->assertStringContainsString('Administradores e corretores', implode(' ', $plan['groups']['Permissões e requisitos']));
    }

    public function test_plain_lines_intro_with_period_and_last_list_item_ending_in_period(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            "Para cadastrar um novo lead no sistema, siga os passos abaixo.\n"
            . "Acesse a página Atendimento, localizada no menu lateral esquerdo.\n"
            . "No canto superior direito da página, clique no botão Novo lead.\n"
            . "Preencha os campos do formulário:\nNome;\nE-mail;\nTelefone;\nInteresse / observações iniciais.\n"
            . "Confira as informações preenchidas.\n"
            . "Clique no botão Cadastrar lead para concluir o cadastro.\n"
            . "Boas práticas\nRecomenda-se preencher o máximo de campos possível.\n"
            . "Permissões de acesso\nAdministradores e corretores podem cadastrar novos leads."
        ));
        $bodies = $this->bodies($plan);

        $this->assertCount(5, $bodies);
        $this->assertStringStartsWith('Acesse a página', $bodies[0]);
        $this->assertSame(['Nome', 'E-mail', 'Telefone', 'Interesse / observações iniciais'], $plan['steps'][2]['items']);
        $this->assertStringContainsString('Recomenda-se', implode(' ', $plan['groups']['Observações']));
        $this->assertStringNotContainsString('siga os passos', implode(' ', $plan['notes']));
    }

    public function test_short_note_after_a_closed_list_is_not_swallowed_as_item(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            "Preencha os campos:\nNome;\nTelefone.\nSomente administradores.\nClique em Salvar."
        ));

        $this->assertSame(['Nome', 'Telefone'], $plan['steps'][0]['items']);
        $this->assertContains('Somente administradores.', $plan['notes']);
    }

    public function test_numbered_conditional_step_is_a_step_and_numbers_are_removed(): void
    {
        $plan = app(ConversationGuide::class)->plan($this->article(
            "1 - Acesse Imóveis e clique em Novo imóvel.\n"
            . "2 - Se houver condomínio, selecione um do mesmo bairro e cidade.\n"
            . "3 - Valores e quantidades não podem ser negativos."
        ));

        $this->assertSame(['Acesse Imóveis e clique em Novo imóvel.', 'Se houver condomínio, selecione um do mesmo bairro e cidade.'], $this->bodies($plan));
        $this->assertSame(['Valores e quantidades não podem ser negativos.'], $plan['notes']);
    }

    public function test_step_shows_its_field_list_and_repeated_continue_advances(): void
    {
        $guide = app(ConversationGuide::class);
        $a = $this->article("1. Acesse Atendimento.\n2. Preencha os campos:\n* Nome;\n* Telefone;\n3. Clique em Cadastrar lead.");
        $state = [];

        $guide->direct($a, 'guided', $state);
        $this->assertSame(0, $state['step']);
        $guide->direct($a, 'guided', $state);                 // "Continuar" de novo: avança
        $this->assertSame(1, $state['step']);
        $r = $guide->direct($a, 'guided', $state);
        $this->assertSame(2, $state['step']);

        $r = $guide->direct($a, 'previous', $state);
        $this->assertStringContainsString("- Nome\n- Telefone", $r['answer']);

        $guide->direct($a, 'full', $state);                   // ver tudo e voltar: retoma a mesma etapa
        $guide->direct($a, 'guided', $state);
        $this->assertSame(1, $state['step']);
    }
}
