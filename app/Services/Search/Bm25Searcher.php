<?php

namespace App\Services\Search;

use Illuminate\Support\Facades\DB;

/**
 * Busca BM25 sobre o índice invertido local.
 * Além do score, devolve a cobertura da consulta (fração do peso IDF dos termos
 * da pergunta que o artigo realmente contém), usada como sinal de confiança.
 */
class Bm25Searcher
{
    private const K1 = 1.2;
    private const B = 0.75;
    private const CHUNK = 500;

    public function __construct(private Bm25Indexer $indexer)
    {
    }

    /**
     * @param string[] $tokens     tokens normalizados da pergunta
     * @param int[]    $articleIds artigos permitidos (escopo de produto/módulo/versão)
     * @return array<int,array{article_id:int,score:float,coverage:float,matched:string[]}>
     */
    public function search(array $tokens, array $articleIds, int $limit = 50): array
    {
        $terms = array_values(array_unique(Bm25Indexer::stems($tokens)));
        $articleIds = array_values(array_unique(array_map('intval', $articleIds)));
        if (!$terms || !$articleIds) {
            return [];
        }

        $this->ensureIndexed($articleIds);

        $n = 0;
        $totalLen = 0.0;
        $rows = [];
        foreach (array_chunk($articleIds, self::CHUNK) as $chunk) {
            $agg = DB::table('nera_index_docs')->whereIn('article_id', $chunk)
                ->selectRaw('count(*) as c, sum(doc_len) as l')->first();
            $n += (int) $agg->c;
            $totalLen += (float) $agg->l;

            $found = DB::table('nera_index_postings as p')
                ->join('nera_index_docs as d', 'd.article_id', '=', 'p.article_id')
                ->whereIn('p.term', $terms)->whereIn('p.article_id', $chunk)
                ->get(['p.term', 'p.article_id', 'p.tf', 'd.doc_len']);
            foreach ($found as $row) {
                $rows[] = $row;
            }
        }
        if ($n === 0) {
            return [];
        }
        $avg = max(1.0, $totalLen / $n);

        $df = array_fill_keys($terms, 0);
        foreach ($rows as $row) {
            $df[(string) $row->term]++;
        }
        $idf = [];
        foreach ($terms as $term) {
            $d = $df[$term];
            $idf[$term] = log(1 + ($n - $d + 0.5) / ($d + 0.5));
        }
        $totalIdf = array_sum($idf);

        $scores = [];
        $matched = [];
        foreach ($rows as $row) {
            $term = (string) $row->term;
            $tf = (float) $row->tf;
            $norm = $tf + self::K1 * (1 - self::B + self::B * ((float) $row->doc_len / $avg));
            $scores[$row->article_id] = ($scores[$row->article_id] ?? 0.0) + $idf[$term] * ($tf * (self::K1 + 1)) / $norm;
            $matched[$row->article_id][$term] = $idf[$term];
        }

        $out = [];
        foreach ($scores as $id => $score) {
            $out[] = [
                'article_id' => (int) $id,
                'score' => $score,
                'coverage' => $totalIdf > 0 ? min(1.0, array_sum($matched[$id]) / $totalIdf) : 0.0,
                'matched' => array_map('strval', array_keys($matched[$id])),
            ];
        }
        usort($out, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['article_id'] <=> $b['article_id']));

        return array_slice($out, 0, max(1, $limit));
    }

    /** Indexa sob demanda qualquer artigo do escopo que ainda não esteja no índice. */
    public function ensureIndexed(array $articleIds): void
    {
        foreach (array_chunk($articleIds, self::CHUNK) as $chunk) {
            $have = DB::table('nera_index_docs')->whereIn('article_id', $chunk)->pluck('article_id')->all();
            foreach (array_diff($chunk, $have) as $id) {
                $this->indexer->index((int) $id);
            }
        }
    }
}
