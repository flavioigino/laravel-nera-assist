<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\Learning\LearningEngine;
class Learn extends Command {
 protected $signature='nera:learn {--dry-run : Não gravar execução}';
 protected $description='Analisa uma amostra limitada de interações; não modifica conhecimentos';
 public function handle(LearningEngine $engine, \App\Services\Learning\SuggestionGenerator $generator, \App\Services\Learning\GapMatcher $gaps): int {
  if(!config('nera-learning.enabled')){$this->warn('Aprendizado desativado.');return self::SUCCESS;}
  $stats=$engine->analyze((int)config('nera-learning.days',30),(int)config('nera-learning.sample_size',500),!$this->option('dry-run'));
  $suggestions=$generator->generate((int)config('nera-learning.days',30),(int)config('nera-learning.sample_size',500),!$this->option('dry-run'));
  $this->line('Sugestões: '.json_encode($suggestions));
  $this->line('Sugestões por evidência (perguntas sem resposta -> artigo provável): '.json_encode($gaps->generate((int)config('nera-learning.days',30),(int)config('nera-learning.sample_size',500),!$this->option('dry-run'))));
  $this->table(['Indicador','Total'],array_map(fn($k,$v)=>[$k,$v],array_keys($stats),array_values($stats)));return self::SUCCESS;
 }
}
