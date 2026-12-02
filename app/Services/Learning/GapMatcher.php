<?php

namespace App\Services\Learning;

use App\Services\Knowledge\KnowledgeEngine;
use App\Services\NLP\TextProcessor;
use App\Services\Search\Concepts;
use App\Services\Search\Spelling;
use Illuminate\Support\Facades\DB;

/**
 * Aprendizado guiado por evidência: pega as perguntas reais que o chat não soube responder
 * (incerta/sem resposta), reavalia com o motor atual e propõe, para revisão humana,
 * "adicionar esta pergunta ao artigo X" quando um único artigo cobre claramente a pergunta.
 * Nada é aplicado sozinho: a sugestão entra como `alternative` pendente.
 */
class GapMatcher
{
    public function __construct(
        private KnowledgeEngine $engine,
        private TextProcessor $processor,
        private Spelling $spelling,
    ) {
    }

    /**
     * @return array{stats:array<string,int>,groups:array<string,array>,unknown:array<string,int>}
     */
    public function analyze(int $days, int $limit): array
    {
        $rows = DB::table('conversation_messages as m')
            ->join('conversations as c', 'c.id', '=', 'm.conversation_id')
            ->whereIn('m.status', ['uncertain', 'unanswered'])
            ->whereNotNull('m.learning_product_id')
            ->where('m.created_at', '>=', now()->subDays(max(1, min(90, $days))))
            ->orderByDesc('m.created_at')
            ->limit(max(1, min(500, $limit)))
            ->get(['m.question', 'm.learning_product_id', 'm.learning_module_id', 'm.learning_version', 'c.installation_id']);

        $stats = ['scanned' => 0, 'skipped' => 0, 'resolved' => 0, 'with_proposal' => 0, 'without_proposal' => 0];
        $groups = [];
        $words = [];

        foreach ($rows as $r) {
            $question = trim((string) $r->question);
            // Mesma política de privacidade do gerador de sugestões: nada de números, e-mails ou segredos.
            if ($question === '' || mb_strlen($question) > 190 || preg_match('/[0-9@]|senha|password|token|cpf|cnpj/i', $question)) {
                $stats['skipped']++;
                continue;
            }
            $product = (int) $r->learning_product_id;
            $module = $r->learning_module_id !== null ? (int) $r->learning_module_id : null;
            $version = $r->learning_version ?: null;

            $nlp = $this->processor->process($question, $product);
            $tokens = array_values(array_unique($nlp['kept']));
            if (count($tokens) < 2 || count($tokens) > 12) {
                $stats['skipped']++;
                continue;
            }
            $stats['scanned']++;

            $result = $this->engine->search($question, $product, $module, $version);
            foreach (explode(' ', $nlp['normalized']) as $word) {
                if (strlen($word) >= 4 && !ctype_digit($word)) {
                    $words[$word] = ($words[$word] ?? 0) + 1;
                }
            }
            if ($result['status'] === 'answered') {
                $stats['resolved']++;
                continue;
            }

            $proposal = $result['proposal'] ?? null;
            $proposal ? $stats['with_proposal']++ : $stats['without_proposal']++;
            $key = hash('sha256', json_encode([$product, $module, $version, $proposal['article_id'] ?? 'gap', $nlp['normalized']], JSON_THROW_ON_ERROR));
            $groups[$key] ??= [
                'product_id' => $product, 'module_id' => $module, 'version' => $version,
                'article_id' => $proposal['article_id'] ?? null,
                'text' => $nlp['normalized'], 'raw' => $question, 'terms' => $tokens, 'status' => $result['status'],
                'evidence' => $proposal, 'count' => 0, 'sites' => [],
            ];
            $groups[$key]['count']++;
            $groups[$key]['sites'][(int) $r->installation_id] = true;
        }

        return ['stats' => $stats, 'groups' => $groups, 'unknown' => $this->unknownWords($words)];
    }

    /** Palavras das perguntas que o sistema não conhece (candidatas a sinônimo/vocabulário). */
    private function unknownWords(array $words): array
    {
        if (!$words) {
            return [];
        }
        $all = array_map('strval', array_keys($words));
        $known = [];
        foreach (array_chunk($all, 400) as $chunk) {
            foreach (DB::table('nera_index_vocab')->whereIn('term', $chunk)->distinct()->pluck('term') as $t) {
                $known[(string) $t] = true;
            }
        }
        foreach ($this->spelling->knownRuleWords() as $t) {
            $known[$t] = true;
        }
        $unknown = [];
        foreach ($words as $word => $count) {
            $word = (string) $word;
            if (!isset($known[$word]) && !Concepts::knows($word) && !$this->spelling->correct([$word])['corrections']) {
                $unknown[$word] = $count;
            }
        }
        arsort($unknown);

        return array_slice($unknown, 0, 30, true);
    }

    /**
     * Cria/atualiza sugestões `alternative` pendentes. Só entra se houver artigo proposto e
     * (confirmação lexical pelo BM25 OU a mesma pergunta apareceu 2+ vezes).
     *
     * @return array{alternative:int}
     */
    public function generate(int $days, int $limit, bool $persist = false): array
    {
        $analysis = $this->analyze($days, $limit);
        $out = [];
        foreach ($analysis['groups'] as $key => $g) {
            $strong = (bool) ($g['evidence']['bm25'] ?? false);
            if ($g['article_id'] === null || (!$strong && $g['count'] < 2)) {
                continue;
            }
            $out[$key] = [
                'product_id' => $g['product_id'], 'module_id' => $g['module_id'], 'version' => $g['version'],
                'type' => 'alternative', 'article_id' => $g['article_id'],
                'payload' => json_encode([
                    'terms' => $g['terms'], 'variants' => [$g['text']], 'source' => 'gap_match',
                    'evidence' => ['overlap' => $g['evidence']['overlap'], 'lexical' => $strong],
                ], JSON_THROW_ON_ERROR),
                'occurrences' => $g['count'], 'installations' => count($g['sites']),
            ];
        }

        if ($persist) {
            DB::transaction(function () use ($out): void {
                foreach ($out as $key => $row) {
                    $existing = DB::table('learning_suggestions')->where('fingerprint', $key)->lockForUpdate()->first();
                    if (!$existing) {
                        DB::table('learning_suggestions')->insertOrIgnore($row + ['fingerprint' => $key, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
                    } elseif ($existing->status === 'pending') {
                        DB::table('learning_suggestions')->where('id', $existing->id)->update([
                            'payload' => $row['payload'], 'occurrences' => $row['occurrences'], 'installations' => $row['installations'], 'updated_at' => now(),
                        ]);
                    }
                }
            });
        }

        return ['alternative' => count($out)];
    }
}
