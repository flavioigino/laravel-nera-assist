<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\Learning\ConfidenceCalibrator;
class CalibrateConfidence extends Command {
 protected $signature='nera:calibrate-confidence {--apply : Gravar perfis de confiança}';
 protected $description='Simula ou atualiza perfis conservadores de confiança';
 public function handle(ConfidenceCalibrator $calibrator): int {
  if(!config('nera-learning.enabled')){$this->warn('Aprendizado desativado.');return self::SUCCESS;}
  $stats=$calibrator->rebuild((bool)$this->option('apply'));
  $this->line(json_encode($stats));return self::SUCCESS;
 }
}
