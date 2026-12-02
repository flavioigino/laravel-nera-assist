<?php
namespace App\Console\Commands;
use App\Services\Learning\AutomaticLearner;
use Illuminate\Console\Command;
class AutomaticLearn extends Command
{
    protected $signature='nera:auto-learn {--apply : Aplicar sugestões elegíveis}';
    protected $description='Simula ou aplica perguntas alternativas de baixo risco';
    public function handle(AutomaticLearner $learner): int
    {
        if (!config('nera-learning.enabled') || ($this->option('apply') && !config('nera-learning.automatic_enabled'))) { $this->warn('Aprendizado desativado.'); return self::SUCCESS; }
        $stats=$learner->run((bool)$this->option('apply'));
        $this->table(['Indicador','Total'],array_map(fn($k,$v)=>[$k,$v],array_keys($stats),array_values($stats)));
        return self::SUCCESS;
    }
}
