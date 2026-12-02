<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\Learning\LearningEngine;
class LearningStats extends Command {
 protected $signature='nera:learning-stats';
 protected $description='Estatísticas da amostra atual, sem gravação';
 public function handle(LearningEngine $engine): int {
  $stats=$engine->analyze((int)config('nera-learning.days',30),(int)config('nera-learning.sample_size',500));
  $this->table(['Indicador','Total'],array_map(fn($k,$v)=>[$k,$v],array_keys($stats),array_values($stats)));return self::SUCCESS;
 }
}
