<?php

namespace App\Services\Search;

use App\Models\KnowledgeArticle;
use App\Services\NLP\TextProcessor;
use Illuminate\Support\Facades\DB;

/**
 * Mantém o índice invertido local (BM25F simplificado) dos artigos publicados.
 * Cada campo tem um peso; o tf de cada termo é a soma ponderada das ocorrências.
 */
class Bm25Indexer
{
    /** Mudar este número força a reindexação completa no próximo nera:index. */
    public const VERSION = 3;

    public const WEIGHTS = [
        'title' => 3.0,
        'question' => 2.5,
        'keyword' => 2.0,
        'tag' => 2.0,
        'answer' => 1.0,
    ];

    public function __construct(private TextProcessor $processor)
    {
    }

    /** @param string[] $tokens tokens já normalizados */
    public static function stems(array $tokens): array
    {
        $out = [];
        foreach ($tokens as $token) {
            if (!is_string($token) || $token === '') {
                continue;
            }
            $stem = Stemmer::stem($token);
            if ($stem !== '') {
                $out[] = mb_substr($stem, 0, 64);
            }
        }

        return $out;
    }

    public function fingerprint(KnowledgeArticle $a): string
    {
        return hash('sha256', json_encode([
            self::VERSION,
            $a->title,
            $a->answer,
            $a->status,
            $a->questions->pluck('text')->sort()->values()->all(),
            $a->keywords->pluck('text')->sort()->values()->all(),
            $a->tags->pluck('name')->sort()->values()->all(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** Indexa (ou remove, se não estiver publicado) um artigo. Retorna true se ficou indexado. */
    public function index(int|KnowledgeArticle $article): bool
    {
        $a = $article instanceof KnowledgeArticle ? $article : KnowledgeArticle::find($article);
        if (!$a) {
            if (is_int($article)) {
                $this->remove($article);
            }

            return false;
        }

        $a->load('category.module', 'questions', 'keywords', 'tags');
        if ($a->status !== 'published' || !$a->category?->module) {
            $this->remove((int) $a->id);

            return false;
        }

        $product = (int) $a->category->module->product_id;
        $weighted = [];
        $vocab = [];
        $length = 0.0;
        $add = function (string $text, float $weight) use (&$weighted, &$vocab, &$length, $product): void {
            $processed = $this->processor->process($text, $product);
            $kept = $processed['kept'];
            // Vocabulário: palavras como foram escritas (antes de sinônimos) e as canônicas.
            foreach (array_merge(explode(' ', $processed['normalized']), $kept) as $raw) {
                if (is_string($raw) && strlen($raw) >= 4 && !ctype_digit($raw)) {
                    $vocab[mb_substr($raw, 0, 64)] = true;
                }
            }
            foreach (self::stems($kept) as $stem) {
                $key = (string) $stem;
                $weighted[$key] = ($weighted[$key] ?? 0.0) + $weight;
                $length += $weight;
            }
        };

        $add((string) $a->title, self::WEIGHTS['title']);
        foreach ($a->questions as $q) {
            $add((string) $q->text, self::WEIGHTS['question']);
        }
        foreach ($a->keywords as $k) {
            $add((string) $k->text, self::WEIGHTS['keyword']);
        }
        foreach ($a->tags as $t) {
            $add((string) $t->name, self::WEIGHTS['tag']);
        }
        $add((string) $a->answer, self::WEIGHTS['answer']);

        $rows = [];
        foreach ($weighted as $term => $tf) {
            $rows[] = ['term' => (string) $term, 'article_id' => $a->id, 'tf' => $tf];
        }
        $vocabRows = [];
        foreach (array_keys($vocab) as $term) {
            $vocabRows[] = ['term' => (string) $term, 'article_id' => $a->id];
        }
        $fingerprint = $this->fingerprint($a);

        DB::transaction(function () use ($a, $rows, $vocabRows, $length, $fingerprint): void {
            DB::table('nera_index_postings')->where('article_id', $a->id)->delete();
            DB::table('nera_index_vocab')->where('article_id', $a->id)->delete();
            foreach (array_chunk($vocabRows, 400) as $chunk) {
                DB::table('nera_index_vocab')->insert($chunk);
            }
            foreach (array_chunk($rows, 400) as $chunk) {
                DB::table('nera_index_postings')->insert($chunk);
            }
            DB::table('nera_index_docs')->updateOrInsert(
                ['article_id' => $a->id],
                ['doc_len' => $length, 'fingerprint' => $fingerprint, 'indexed_at' => now()]
            );
        });

        return true;
    }

    public function remove(int $articleId): void
    {
        DB::table('nera_index_postings')->where('article_id', $articleId)->delete();
        DB::table('nera_index_vocab')->where('article_id', $articleId)->delete();
        DB::table('nera_index_docs')->where('article_id', $articleId)->delete();
    }

    /**
     * Sincroniza o índice com a base. Sem $force, só reindexa o que mudou.
     *
     * @return array{indexed:int,skipped:int,removed:int}
     */
    public function rebuild(bool $force = false): array
    {
        $stats = ['indexed' => 0, 'skipped' => 0, 'removed' => 0];
        $known = DB::table('nera_index_docs')->pluck('fingerprint', 'article_id')->all();
        $seen = [];

        foreach (KnowledgeArticle::where('status', 'published')->with('category.module', 'questions', 'keywords', 'tags')->cursor() as $a) {
            $seen[$a->id] = true;
            if (!$force && ($known[$a->id] ?? null) === $this->fingerprint($a)) {
                $stats['skipped']++;
                continue;
            }
            $this->index($a) ? $stats['indexed']++ : $stats['removed']++;
        }

        foreach (array_keys($known) as $id) {
            if (!isset($seen[$id])) {
                $this->remove((int) $id);
                $stats['removed']++;
            }
        }

        return $stats;
    }
}
