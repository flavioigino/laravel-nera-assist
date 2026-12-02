<?php

namespace App\Console\Commands;

use App\Models\KnowledgeArticle;
use App\Services\NLP\TextProcessor;
use App\Services\Search\Concepts;
use Illuminate\Console\Command;

class AuditKnowledge extends Command
{
    protected $signature = 'nera:audit {--show=25 : máximo de linhas por tabela} {--strict : retorna erro se houver duplicidade}';
    protected $description = 'Audita a base: perguntas repetidas entre artigos, títulos equivalentes e artigos sem resposta (nada é alterado)';

    public function handle(TextProcessor $processor): int
    {
        $articles = KnowledgeArticle::where('status', 'published')->with('category.module', 'questions')->get();
        $labels = [];
        $titles = [];
        $empty = [];

        foreach ($articles as $a) {
            $product = (int) $a->category->module->product_id;
            $scope = $product . '|' . ($a->version ?: '');
            if (trim((string) $a->answer) === '') {
                $empty[] = [$a->id, $a->title];
            }
            foreach (array_merge([$a->title], $a->questions->pluck('text')->all()) as $label) {
                $kept = array_values(array_unique($processor->process($label, $product)['kept']));
                sort($kept);
                if (count($kept) >= 2) {
                    $labels[$scope . '|' . implode(' ', $kept)][$a->id][] = $label;
                }
            }
            $concepts = Concepts::of($processor->process($a->title, $product)['kept']);
            sort($concepts);
            if (count($concepts) >= 2) {
                $titles[$scope . '|' . implode(' ', $concepts)][$a->id] = $a->title;
            }
        }

        $byId = $articles->pluck('title', 'id');
        $show = max(1, (int) $this->option('show'));
        $dupRows = [];
        foreach ($labels as $perArticle) {
            if (count($perArticle) > 1) {
                $dupRows[] = [mb_substr((string) array_values($perArticle)[0][0], 0, 55), implode(' | ', array_map(fn ($id) => '#' . $id . ' ' . mb_substr((string) $byId[$id], 0, 30), array_keys($perArticle)))];
            }
        }
        $titleRows = [];
        foreach ($titles as $perArticle) {
            if (count($perArticle) > 1) {
                $titleRows[] = [implode(' | ', array_map(fn ($id, $t) => '#' . $id . ' ' . mb_substr($t, 0, 35), array_keys($perArticle), $perArticle))];
            }
        }

        $this->info(sprintf('Artigos publicados: %d | perguntas iguais em artigos diferentes: %d | títulos equivalentes: %d | sem resposta: %d', $articles->count(), count($dupRows), count($titleRows), count($empty)));
        if ($dupRows) {
            $this->warn('Mesma pergunta em mais de um artigo: o chat recusa por ambiguidade. Mantenha um artigo por assunto ou diferencie as perguntas.');
            $this->table(['Pergunta', 'Artigos'], array_slice($dupRows, 0, $show));
        }
        if ($titleRows) {
            $this->warn('Títulos com os mesmos conceitos (possíveis duplicatas do mesmo assunto):');
            $this->table(['Artigos'], array_slice($titleRows, 0, $show));
        }
        if ($empty) {
            $this->warn('Publicados sem resposta (o chat não consegue responder com eles):');
            $this->table(['ID', 'Título'], array_slice($empty, 0, $show));
        }

        return ($this->option('strict') && ($dupRows || $titleRows || $empty)) ? self::FAILURE : self::SUCCESS;
    }
}
