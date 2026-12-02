<?php

namespace App\Console\Commands;

use App\Models\KnowledgeArticle;
use App\Services\Knowledge\KnowledgeEngine;
use Illuminate\Console\Command;

class EvaluateEngine extends Command
{
    protected $signature = 'nera:eval {--product= : ID do produto} {--show=20 : máximo de falhas exibidas} {--strict : retorna erro se houver resposta errada} {--debug : mostra conceitos, cobertura e sobreposição de cada falha} {--golden= : Arquivo JSON com paráfrases reais (padrão: database/eval/golden.json)}';
    protected $description = 'Mede a qualidade do motor: acerto, recusa e resposta errada (original, com erro de digitação e fora do escopo)';

    /** Perguntas sem relação com a base: o motor deve recusar. */
    private const OUT_OF_SCOPE = [
        'Qual a previsão do tempo para hoje',
        'Quem ganhou o jogo ontem',
        'Me passe uma receita de bolo de chocolate',
        'Qual é o preço do dólar',
        'Como instalar o Windows no computador',
        'Me conte uma piada',
        'Quem é o presidente da França',
        'Como emagrecer rápido',
        'Traduza hello world para português',
        'Qual a capital da Austrália',
    ];

    private array $stats = [];
    private array $failures = [];
    private array $paths = [];

    public function handle(KnowledgeEngine $engine): int
    {
        $articles = KnowledgeArticle::where('status', 'published')->with('category.module', 'questions')
            ->when($this->option('product'), fn ($q, $p) => $q->whereHas('category.module', fn ($m) => $m->where('product_id', (int) $p)))
            ->get();
        if ($articles->isEmpty()) {
            $this->warn('Nenhum artigo publicado para avaliar.');

            return self::SUCCESS;
        }
        $titles = $articles->pluck('title', 'id')->all();

        foreach ($articles as $a) {
            $product = (int) $a->category->module->product_id;
            $queries = array_values(array_unique(array_merge([$a->title], $a->questions->pluck('text')->all())));
            foreach ($queries as $q) {
                $this->check($engine, 'original', $q, $a, $product, $titles);
                $typo = $this->typo($q, (int) $a->id);
                if ($typo !== null) {
                    $this->check($engine, 'erro de digitação', $typo, $a, $product, $titles);
                }
            }
        }
        $products = $articles->map(fn ($a) => (int) $a->category->module->product_id)->unique();
        foreach ($products as $product) {
            foreach (self::OUT_OF_SCOPE as $q) {
                $this->check($engine, 'fora do escopo', $q, null, $product, $titles);
            }
        }

        $golden = $this->golden();
        if ($golden !== null) {
            $byTitle = $articles->keyBy('title');
            foreach ($golden['cases'] ?? [] as $case) {
                $a = $byTitle[$case['title'] ?? ''] ?? null;
                if (!$a) {
                    $this->warn('Golden: artigo não encontrado: ' . ($case['title'] ?? '?'));
                    continue;
                }
                foreach ($case['queries'] ?? [] as $q) {
                    $this->check($engine, 'paráfrase (golden)', (string) $q, $a, (int) $a->category->module->product_id, $titles);
                }
            }
            foreach ($products as $product) {
                foreach ($golden['negatives'] ?? [] as $q) {
                    $this->check($engine, 'fora do escopo (golden)', (string) $q, null, $product, $titles);
                }
            }
        }

        $rows = [];
        $wrong = 0;
        foreach ($this->stats as $variant => $s) {
            $wrong += $s['wrong'];
            $pct = fn (int $n) => $s['total'] ? number_format(100 * $n / $s['total'], 1) . '%' : '-';
            $rows[] = [$variant, $s['total'], $s['correct'] . ' (' . $pct($s['correct']) . ')', $s['wrong'] . ' (' . $pct($s['wrong']) . ')', $s['refused'] . ' (' . $pct($s['refused']) . ')'];
        }
        $this->table(['Variante', 'Total', 'Corretas', 'Erradas (grave)', 'Recusadas'], $rows);
        $this->line('Em "fora do escopo", recusar é o resultado correto.');
        $pathRows = [];
        foreach ($this->paths as $path => $c) {
            $pathRows[] = [$path, $c['certas'], $c['erradas']];
        }
        $this->table(['Caminho da resposta', 'Certas', 'Erradas'], $pathRows);

        // Respostas erradas (erro grave) primeiro.
        usort($this->failures, fn ($a, $b) => (int) !preg_match('/^(ERRADA|RESPONDEU)/', $a['outcome']) <=> (int) !preg_match('/^(ERRADA|RESPONDEU)/', $b['outcome']));
        $show = max(0, (int) $this->option('show'));
        foreach (array_slice($this->failures, 0, $show) as $f) {
            $this->line("[{$f['variant']}] \"{$f['query']}\" -> {$f['outcome']}");
            if ($this->option('debug') && $f['debug'] !== '') {
                $this->line('    ' . $f['debug']);
            }
        }
        if (count($this->failures) > $show) {
            $this->line('... e mais ' . (count($this->failures) - $show) . ' falhas (use --show=N).');
        }

        return ($this->option('strict') && $wrong > 0) ? self::FAILURE : self::SUCCESS;
    }

    private function debugLine(array $r, array $titles): string
    {
        $d = $r['debug'] ?? null;
        if (!$d) {
            return '';
        }
        $name = fn ($id) => mb_substr((string) ($titles[$id] ?? $id), 0, 38);
        $cover = [];
        foreach (array_slice($d['cover'] ?? [], 0, 3, true) as $id => $n) {
            $cover[] = $name($id) . '=' . $n;
        }
        $overlap = $d['overlap'] ?? [];
        arsort($overlap);
        $top = [];
        foreach (array_slice($overlap, 0, 3, true) as $id => $n) {
            $top[] = $name($id) . '=' . $n;
        }
        $fix = $r['corrections'] ?? [];

        return 'conceitos=[' . implode(',', $d['concepts'] ?? []) . '] cobertura=[' . implode('; ', $cover) . '] sobreposição=[' . implode('; ', $top) . ']'
            . ($fix ? ' correções=' . json_encode($fix, JSON_UNESCAPED_UNICODE) : '');
    }

    private function golden(): ?array
    {
        $path = $this->option('golden') ?: base_path('database/eval/golden.json');
        if (!is_string($path) || !is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    private function check(KnowledgeEngine $engine, string $variant, string $query, ?KnowledgeArticle $expected, int $product, array $titles): void
    {
        $r = $engine->search($query, $product, null, $expected?->version);
        $answered = $r['status'] === 'answered';
        $isRight = $answered && $expected !== null && (int) $r['article_id'] === (int) $expected->id;
        if ($answered) {
            $key = (string) ($r['reason'] ?? '?');
            $this->paths[$key] ??= ['certas' => 0, 'erradas' => 0];
            $this->paths[$key][$isRight ? 'certas' : 'erradas']++;
        }
        $this->stats[$variant] ??= ['total' => 0, 'correct' => 0, 'wrong' => 0, 'refused' => 0];
        $this->stats[$variant]['total']++;

        if ($expected === null) {
            if ($answered) {
                $this->stats[$variant]['wrong']++;
                $this->failures[] = ['debug' => $this->debugLine($r, $titles), 'variant' => $variant, 'query' => $query, 'outcome' => 'RESPONDEU (' . ($r['reason'] ?? '?') . '): ' . ($titles[$r['article_id']] ?? '#' . $r['article_id'])];
            } else {
                $this->stats[$variant]['correct']++;
            }

            return;
        }
        if ($answered && (int) $r['article_id'] === (int) $expected->id) {
            $this->stats[$variant]['correct']++;
        } elseif ($answered) {
            $this->stats[$variant]['wrong']++;
            $this->failures[] = ['debug' => $this->debugLine($r, $titles), 'variant' => $variant, 'query' => $query, 'outcome' => 'ERRADA (' . ($r['reason'] ?? '?') . '): respondeu "' . ($titles[$r['article_id']] ?? '#' . $r['article_id']) . '" em vez de "' . $expected->title . '"'];
        } else {
            $this->stats[$variant]['refused']++;
            $this->failures[] = ['debug' => $this->debugLine($r, $titles), 'variant' => $variant, 'query' => $query, 'outcome' => 'recusada (' . ($r['reason'] ?? '?') . ') esperado "' . $expected->title . '"'];
        }
    }

    /** Troca duas letras vizinhas da maior palavra (determinístico por artigo). */
    private function typo(string $text, int $seed): ?string
    {
        preg_match_all('/\pL{6,}/u', $text, $m);
        $words = $m[0];
        if (!$words) {
            return null;
        }
        usort($words, fn ($a, $b) => (mb_strlen($b) <=> mb_strlen($a)) ?: strcmp($a, $b));
        $word = $words[0];
        $chars = mb_str_split($word);
        $i = 1 + ($seed % (count($chars) - 3));
        if ($chars[$i] === $chars[$i + 1]) {
            return null;
        }
        [$chars[$i], $chars[$i + 1]] = [$chars[$i + 1], $chars[$i]];

        return preg_replace('/' . preg_quote($word, '/') . '/u', implode('', $chars), $text, 1);
    }
}
