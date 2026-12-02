<?php

namespace App\Services\Search;

use App\Services\NLP\TextNormalizer;
use App\Services\NLP\TextProcessor;
use Illuminate\Support\Facades\DB;

/**
 * Corrige erros de digitação usando apenas o vocabulário da própria base de conhecimento.
 * Conservador: só corrige palavras com 5+ letras, desconhecidas, que mantenham a primeira
 * letra e estejam a 1 edição (2 para palavras com 8+ letras) de uma palavra conhecida.
 */
class Spelling
{
    private const PROTECTED = ['nao', 'sem', 'nem', 'nunca', 'jamais'];

    private ?array $ruleWords = null;

    public function __construct(private TextNormalizer $normalizer)
    {
    }

    /** @return string[] */
    public function knownRuleWords(): array
    {
        return $this->ruleWords();
    }

    /** Palavras dos dicionários de NLP (sinônimos, stop words, abreviações...), também consideradas corretas. */
    private function ruleWords(): array
    {
        if ($this->ruleWords !== null) {
            return $this->ruleWords;
        }
        $words = [];
        foreach (TextProcessor::TABLES as $table) {
            foreach (DB::table($table)->where('is_active', true)->get(['term', 'value']) as $row) {
                foreach ([$row->term, $row->value] as $text) {
                    foreach (explode(' ', $this->normalizer->normalize((string) $text)) as $w) {
                        if (strlen($w) >= 4 && !ctype_digit($w)) {
                            $words[$w] = true;
                        }
                    }
                }
            }
        }

        return $this->ruleWords = array_map('strval', array_keys($words));
    }

    /**
     * @param string[] $tokens tokens normalizados
     * @return array{tokens:string[],corrections:array<string,string>}
     */
    public function correct(array $tokens): array
    {
        $candidates = [];
        foreach ($tokens as $t) {
            if (is_string($t) && strlen($t) >= 5 && !ctype_digit($t) && !in_array($t, self::PROTECTED, true) && !Concepts::knows($t)) {
                $candidates[$t] = true;
            }
        }
        $candidates = array_map('strval', array_keys($candidates));
        if (!$candidates) {
            return ['tokens' => $tokens, 'corrections' => []];
        }

        $known = array_merge(
            DB::table('nera_index_vocab')->whereIn('term', $candidates)->distinct()->pluck('term')->map('strval')->all(),
            array_intersect($candidates, $this->ruleWords())
        );
        $corrections = [];
        foreach (array_diff($candidates, $known) as $word) {
            $best = $this->nearest($word);
            if ($best !== null) {
                $corrections[$word] = $best;
            }
        }
        if (!$corrections) {
            return ['tokens' => $tokens, 'corrections' => []];
        }

        return [
            'tokens' => array_map(fn ($t) => $corrections[$t] ?? $t, $tokens),
            'corrections' => $corrections,
        ];
    }

    private function nearest(string $word): ?string
    {
        $len = strlen($word);
        $max = $len >= 8 ? 2 : 1;
        $rows = DB::table('nera_index_vocab')
            ->where('term', 'like', substr($word, 0, 1) . '%')
            ->whereRaw('length(term) between ? and ?', [$len - $max, $len + $max])
            ->groupBy('term')
            ->get(['term', DB::raw('count(*) as df')]);

        $pool = [];
        foreach ($rows as $row) {
            $pool[(string) $row->term] = (int) $row->df;
        }
        foreach ($this->ruleWords() as $w) {
            if ($w[0] === $word[0] && abs(strlen($w) - $len) <= $max) {
                $pool[$w] = $pool[$w] ?? 0;
            }
        }

        $best = null;
        $bestDistance = $max + 1;
        $bestDf = 0;
        foreach ($pool as $term => $df) {
            $term = (string) $term;
            $distance = EditDistance::osa($word, $term);
            if ($distance < 1 || $distance > $max) {
                continue;
            }
            if ($distance < $bestDistance
                || ($distance === $bestDistance && ($df > $bestDf || ($df === $bestDf && $term < (string) $best)))) {
                $best = $term;
                $bestDistance = $distance;
                $bestDf = $df;
            }
        }

        return $best;
    }
}
