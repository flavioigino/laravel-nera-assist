<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class PurgeAssistHistory extends Command {
 protected $signature='nera:purge-history {--apply : Efetivar a exclusão}';
 protected $description='Remove conversas antigas e suas mensagens em lotes; simulação por padrão';
 public function handle(): int {
  $days=max(30,(int)config('nera-engine.retention_days',90));$cutoff=now()->subDays($days);
  $q=DB::table('conversations')->where('updated_at','<',$cutoff);
  $this->info('Conversas elegíveis: '.$q->count());if(!$this->option('apply'))return self::SUCCESS;
  $deleted=0;do{$ids=(clone $q)->orderBy('id')->limit(200)->pluck('id');if($ids->isEmpty())break;$deleted+=(clone $q)->whereIn('id',$ids)->delete();}while(true);
  $this->info('Conversas excluídas: '.$deleted);return self::SUCCESS;
 }
}
