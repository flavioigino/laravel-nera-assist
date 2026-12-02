<?php

namespace App\Console\Commands;

use App\Models\KnowledgeArticle;
use App\Services\Learning\GapMatcher;
use Illuminate\Console\Command;

class ShowGaps extends Command
{
    protected $signature = 'nera:gaps {--days=30} {--limit=300} {--export : Grava storage/app/nera-gaps.json para curadoria}';
    protected $description = 'Perguntas reais sem resposta, artigo provável de cada uma e palavras desconhecidas (nada é alterado)';

    public function handle(GapMatcher $matcher): int
    {
        $a = $matcher->analyze((int) $this->option('days'), (int) $this->option('limit'));
        $s = $a['stats'];
        $this->info(sprintf(
            'Analisadas: %d | já resolvidas pelo motor atual: %d | com artigo provável: %d | sem proposta: %d | ignoradas (dados sensíveis/curtas): %d',
            $s['scanned'], $s['resolved'], $s['with_proposal'], $s['without_proposal'], $s['skipped']
        ));

        $groups = $a['groups'];
        uasort($groups, fn ($x, $y) => $y['count'] <=> $x['count']);
        $titles = KnowledgeArticle::whereIn('id', array_filter(array_column($groups, 'article_id')))->pluck('title', 'id');

        $rows = [];
        foreach (array_slice($groups, 0, 25, true) as $g) {
            $rows[] = [
                mb_substr($g['raw'], 0, 60), $g['count'],
                $g['article_id'] ? mb_substr((string) $titles[$g['article_id']], 0, 45) : '(nenhum: possível lacuna de conteúdo)',
                $g['evidence'] ? ($g['evidence']['bm25'] ? 'alta' : 'média') : '-',
            ];
        }
        $this->table(['Pergunta', 'Vezes', 'Artigo provável', 'Confiança'], $rows);

        if ($a['unknown']) {
            $this->line('Palavras desconhecidas (candidatas a sinônimo no painel de NLP):');
            $this->table(['Palavra', 'Vezes'], array_map(fn ($w, $n) => [$w, $n], array_keys($a['unknown']), array_values($a['unknown'])));
        }

        if ($this->option('export')) {
            $path = storage_path('app/nera-gaps.json');
            $items = array_values(array_map(fn ($g) => [
                'query' => $g['raw'], 'times' => $g['count'], 'status' => $g['status'],
                'proposed_title' => $g['article_id'] ? ($titles[$g['article_id']] ?? null) : null,
                'confidence' => $g['evidence'] ? ($g['evidence']['bm25'] ? 'alta' : 'média') : null,
            ], $groups));
            file_put_contents($path, json_encode(['_comentario' => 'Confira cada item. Os corretos podem ir para database/eval/golden.json (title + queries).', 'items' => $items], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->info("Exportado: {$path}");
        }

        return self::SUCCESS;
    }
}
