<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Vocabulário do domínio imobiliário (editável depois no painel de NLP). Idempotente. */
class NeraImobSynonymsSeeder extends Seeder
{
    public function run(): void
    {
        $synonyms = [
            'casa' => 'imovel', 'casas' => 'imoveis',
            'apartamento' => 'imovel', 'apartamentos' => 'imoveis',
            'dono' => 'proprietario', 'donos' => 'proprietarios',
            'aluguel' => 'locacao', 'alugueis' => 'locacoes',
            'funcionario' => 'usuario', 'funcionarios' => 'usuarios',
            'funil' => 'kanban',
            'login' => 'usuario', 'logins' => 'usuarios',
            'compromisso' => 'agenda', 'compromissos' => 'agenda',
            'ligacao' => 'interacao', 'ligacoes' => 'interacao', 'telefonema' => 'interacao',
            'contato' => 'interacao', 'contatos' => 'interacao',
            'vendas' => 'comercial',
            'inquilino' => 'locacao', 'inquilinos' => 'locacao',
            'visual' => 'template',
            'movimentacao' => 'lancamento', 'movimentacoes' => 'lancamentos',
            'demonstrativo de resultado' => 'dre',
            'dados pessoais' => 'perfil',
            'pagamento' => 'recebimento', 'pagou' => 'recebimento',
            'baixa' => 'cadastrar',
            'extrato' => 'demonstrativo',
            'dono do imovel' => 'proprietario', 'donos do imovel' => 'proprietarios',
            'coluna' => 'kanban', 'colunas' => 'kanban',
        ];
        foreach ($synonyms as $term => $value) {
            if (!DB::table('synonyms')->whereNull('product_id')->where('term', $term)->exists()) {
                DB::table('synonyms')->insert(['product_id' => null, 'term' => $term, 'value' => $value, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
