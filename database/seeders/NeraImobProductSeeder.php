<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tudo que é específico do produto Nera Imob (vocabulário e ajustes de compreensão) fica aqui,
 * escopado ao produto. O motor do Nera Assist não conhece nenhum termo imobiliário. Idempotente.
 */
class NeraImobProductSeeder extends Seeder
{
    public const SETTINGS = [
        // Palavras que não ajudam a distinguir artigos neste produto.
        'concept_ignore' => ['imobiliario', 'imobiliaria', 'imobiliarios'],
        // Conceitos de contexto que o usuário pode omitir ("modelo de contrato", "financeiro", "site"...).
        'concept_optional' => ['contrat', 'finance', 'comerci', 'site'],
        // Palavras equivalentes neste produto.
        'concept_aliases' => ['modelo' => 'contrato'],
    ];

    public function run(): void
    {
        $product = $this->product();
        DB::table('products')->where('id', $product)->update(['nlp_settings' => json_encode(self::SETTINGS, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);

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
            // Remove a versão global criada por seeders anteriores (vazava para outros produtos).
            DB::table('synonyms')->whereNull('product_id')->where('term', $term)->where('value', $value)->delete();
            if (!DB::table('synonyms')->where('product_id', $product)->where('term', $term)->exists()) {
                DB::table('synonyms')->insert(['product_id' => $product, 'term' => $term, 'value' => $value, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    private function product(): int
    {
        $norm = fn ($v) => preg_replace('/[^a-z0-9]+/', ' ', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', (string) $v)) ?: '');
        $found = DB::table('products')->get()->first(fn ($p) => in_array(trim($norm($p->name)), ['nera imob', 'neraimob'], true) || $p->slug === 'nera-imob');

        return $found ? (int) $found->id : (int) DB::table('products')->insertGetId(['name' => 'Nera Imob', 'slug' => 'nera-imob', 'created_at' => now(), 'updated_at' => now()]);
    }
}
