<?php

namespace App\Console\Commands;

use App\Models\KnowledgeArticle;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextProcessor;
use App\Services\Search\Bm25Indexer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa a base de conhecimento de UM produto a partir de arquivos JSON versionados (database/knowledge/<produto>/).
 * Valida tudo antes de gravar; com --fresh recria a base do produto do zero (categorias, tags, artigos).
 */
class ImportKnowledge extends Command
{
    protected $signature = 'nera:kb:import
        {--path=database/knowledge/nera-imob : Pasta com os arquivos .json}
        {--product=nera-imob : Slug do produto}
        {--fresh : Apaga a base atual DESTE produto antes de importar}
        {--dry-run : Só valida, não grava}
        {--force : Não pede confirmação}';
    protected $description = 'Importa/valida a base de conhecimento de um produto a partir de arquivos JSON';

    public function handle(TextProcessor $processor, ConversationGuide $guide, Bm25Indexer $indexer): int
    {
        $dir = $this->resolve((string) $this->option('path'));
        $files = glob($dir . '/*.json') ?: [];
        sort($files);
        if (!$files) {
            $this->error("Nenhum arquivo .json em {$dir}");

            return self::FAILURE;
        }

        $slug = (string) $this->option('product');
        $existing = $this->findProduct($slug);
        $errors = [];
        $warnings = [];
        $modules = [];
        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (!is_array($data) || empty($data['module']) || empty($data['categories']) || !is_array($data['categories'])) {
                $errors[] = basename($file) . ': JSON inválido ou sem "module"/"categories".';
                continue;
            }
            $modules[] = ['file' => basename($file)] + $data;
        }

        $titles = [];
        $labels = [];
        $rows = [];
        foreach ($modules as $m) {
            $count = 0;
            $questions = 0;
            $steps = 0;
            foreach ($m['categories'] as $c) {
                if (empty($c['name'])) {
                    $errors[] = $m['file'] . ': categoria sem "name".';
                    continue;
                }
                foreach ($c['articles'] ?? [] as $a) {
                    $count++;
                    $where = $m['file'] . ' > ' . ($a['title'] ?? '(sem título)');
                    $title = trim((string) ($a['title'] ?? ''));
                    $answer = trim((string) ($a['answer'] ?? ''));
                    $qs = array_values(array_unique(array_filter(array_map('trim', (array) ($a['questions'] ?? [])))));
                    $kw = array_filter((array) ($a['keywords'] ?? []));
                    if ($title === '' || mb_strlen($title) > 255) {
                        $errors[] = "{$where}: título vazio ou acima de 255 caracteres.";
                    }
                    if (isset($titles[mb_strtolower($title)])) {
                        $errors[] = "{$where}: título repetido (também em {$titles[mb_strtolower($title)]}).";
                    }
                    $titles[mb_strtolower($title)] = $m['file'];
                    if (mb_strlen($answer) < 40) {
                        $errors[] = "{$where}: resposta ausente ou muito curta.";
                    }
                    if (count($qs) < 6) {
                        $errors[] = "{$where}: mínimo de 6 perguntas (tem " . count($qs) . ').';
                    } elseif (count($qs) < 8) {
                        $warnings[] = "{$where}: recomendado 8 ou mais perguntas (tem " . count($qs) . ').';
                    }
                    foreach ($qs as $q) {
                        if (mb_strlen($q) > 190) {
                            $errors[] = "{$where}: pergunta acima de 190 caracteres.";
                        }
                    }
                    if (count($kw) < 4) {
                        $warnings[] = "{$where}: recomendado 4 ou mais palavras-chave.";
                    }
                    if (empty($a['tags'])) {
                        $warnings[] = "{$where}: sem tags.";
                    }

                    $probe = new KnowledgeArticle();
                    $probe->title = $title;
                    $probe->answer = $answer;
                    $plan = $guide->plan($probe);
                    $isProcedure = (bool) preg_match('/^\s*\d+\s*[-.)]/m', $answer);
                    $hasSteps = !empty($plan['steps']) && !(count($plan['steps']) === 1 && trim((string) $plan['steps'][0]['body']) === $answer);
                    if ($isProcedure && !$hasSteps) {
                        $warnings[] = "{$where}: tem lista numerada, mas nenhuma etapa foi reconhecida (verifique os verbos de ação).";
                    }
                    $steps += $hasSteps ? count($plan['steps']) : 0;
                    $questions += count($qs);

                    foreach (array_merge([$title], $qs) as $label) {
                        $kept = array_values(array_unique($processor->process($label, $existing?->id)['kept']));
                        sort($kept);
                        if (count($kept) >= 2) {
                            $labels[implode(' ', $kept)][$title][] = $label;
                        }
                    }
                }
            }
            $rows[] = [$m['file'], $m['module'], count($m['categories']), $count, $questions, $steps];
        }
        foreach ($labels as $key => $perArticle) {
            if (count($perArticle) > 1) {
                $errors[] = 'Pergunta equivalente em artigos diferentes (o chat recusaria por ambiguidade): "' . implode('" | "', array_map(fn ($l) => $l[0], $perArticle)) . '"';
            }
        }

        $this->table(['Arquivo', 'Módulo', 'Categorias', 'Artigos', 'Perguntas', 'Etapas'], $rows);
        foreach (array_slice($warnings, 0, 30) as $w) {
            $this->warn('Aviso: ' . $w);
        }
        if ($errors) {
            foreach ($errors as $e) {
                $this->error($e);
            }
            $this->error('Nada foi gravado: corrija os erros acima.');

            return self::FAILURE;
        }
        if ($this->option('dry-run')) {
            $this->info('Validação concluída sem erros (dry-run: nada foi gravado).');

            return self::SUCCESS;
        }
        if ($this->option('fresh') && !$this->option('force')
            && !$this->confirm("Isto APAGA toda a base de conhecimento atual do produto \"{$slug}\" (artigos, categorias, módulos e sugestões ligadas a eles). Continuar?")) {
            return self::FAILURE;
        }

        $productId = $existing?->id ?? DB::table('products')->insertGetId([
            'name' => Str::of($slug)->replace('-', ' ')->title()->toString(), 'slug' => $slug, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $created = 0;
        $skipped = 0;
        DB::transaction(function () use ($modules, $productId, &$created, &$skipped): void {
            if ($this->option('fresh')) {
                $this->wipe((int) $productId);
            }
            foreach ($modules as $m) {
                $moduleId = $this->ensure('product_modules', ['product_id' => $productId, 'name' => $m['module']]);
                foreach ($m['categories'] as $c) {
                    $categoryId = $this->ensure('knowledge_categories', ['product_module_id' => $moduleId, 'name' => $c['name']]);
                    foreach ($c['articles'] ?? [] as $a) {
                        $exists = KnowledgeArticle::where('knowledge_category_id', $categoryId)->where('title', trim($a['title']))->exists();
                        if ($exists) {
                            $skipped++;
                            continue;
                        }
                        $article = KnowledgeArticle::create([
                            'knowledge_category_id' => $categoryId, 'title' => trim($a['title']), 'answer' => trim($a['answer']),
                            'status' => 'published', 'priority' => (int) ($a['priority'] ?? 0), 'version' => '1',
                        ]);
                        foreach (array_values(array_unique(array_filter(array_map('trim', $a['questions'])))) as $q) {
                            $article->questions()->create(['text' => $q]);
                        }
                        foreach (array_values(array_unique(array_filter(array_map('trim', $a['keywords'] ?? [])))) as $k) {
                            $article->keywords()->create(['text' => $k]);
                        }
                        $tagIds = [];
                        foreach (array_values(array_unique(array_filter(array_map('trim', $a['tags'] ?? [])))) as $t) {
                            $tagIds[] = $this->ensure('knowledge_tags', ['name' => $t]);
                        }
                        $article->tags()->sync($tagIds);
                        $article->revisions()->create(['user_id' => null, 'snapshot' => $article->load('questions', 'keywords', 'tags')->toArray()]);
                        $created++;
                    }
                }
            }
        });

        $stats = $indexer->rebuild(true);
        $this->info("Importados: {$created} | já existentes (preservados): {$skipped} | índice: {$stats['indexed']} artigos.");

        return self::SUCCESS;
    }

    private function resolve(string $path): string
    {
        return (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) ? rtrim($path, '/\\') : base_path(trim($path, '/\\'));
    }

    private function findProduct(string $slug): ?object
    {
        $norm = fn ($v) => trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) (iconv('UTF-8', 'ASCII//TRANSLIT', (string) $v) ?: ''))));
        $want = $norm(str_replace('-', ' ', $slug));

        return DB::table('products')->get()->first(fn ($p) => $p->slug === $slug || $norm($p->name) === $want);
    }

    private function ensure(string $table, array $keys): int
    {
        $row = DB::table($table)->where($keys)->first();

        return $row ? (int) $row->id : (int) DB::table($table)->insertGetId($keys + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function wipe(int $product): void
    {
        $moduleIds = DB::table('product_modules')->where('product_id', $product)->pluck('id')->all();
        $categoryIds = $moduleIds ? DB::table('knowledge_categories')->whereIn('product_module_id', $moduleIds)->pluck('id')->all() : [];
        $articleIds = $categoryIds ? DB::table('knowledge_articles')->whereIn('knowledge_category_id', $categoryIds)->pluck('id')->all() : [];
        foreach (array_chunk($articleIds, 400) as $chunk) {
            DB::table('learning_suggestions')->whereIn('article_id', $chunk)->delete();
            DB::table('knowledge_articles')->whereIn('id', $chunk)->delete(); // cascata: perguntas, palavras-chave, tags, revisões e índice
        }
        if ($categoryIds) {
            DB::table('knowledge_categories')->whereIn('id', $categoryIds)->delete();
        }
        if ($moduleIds) {
            DB::table('product_modules')->whereIn('id', $moduleIds)->delete();
        }
        DB::table('knowledge_tags')->whereNotIn('id', DB::table('knowledge_article_tag')->select('knowledge_tag_id'))->delete();
    }
}
