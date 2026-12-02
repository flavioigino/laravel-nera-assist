<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Database\Seeders\NeraImobRebuildSeeder;
use Database\Seeders\NlpSeeder;
class RebuildNeraKnowledge extends Command {
 protected $signature = 'nera:rebuild-knowledge {--apply : Aplica limpeza global e importação} {--confirm= : Confirmação textual}';
 protected $description = 'Prévia ou reconstrução global da base e histórico de aprendizado';
 public function handle(): int {
  $tables=['learning_revisions','learning_suggestions','learning_confidence','learning_runs','conversation_messages','conversations','knowledge_revisions','knowledge_article_tag','knowledge_keywords','knowledge_questions','knowledge_articles','knowledge_tags','knowledge_categories','product_modules','intent_patterns','intents','spelling_corrections','abbreviations','stop_words','dictionary_entries','synonyms','vocabulary'];
  $this->warn('Escopo GLOBAL: todos os produtos. Preserva produtos, instalações, usuários e permissões. Apaga conversas e feedbacks.');
  $this->table(['Tabela','Registros'],array_map(fn($t)=>[$t,DB::table($t)->count()],$tables));
  if(!$this->option('apply')) return self::SUCCESS;
  if($this->option('confirm')!=='RECONSTRUIR-TUDO') { $this->error('Confirmação inválida.'); return self::FAILURE; }
  if(!app()->isDownForMaintenance()){ $this->error('Coloque a aplicação em manutenção e interrompa o scheduler antes de continuar.'); return self::FAILURE; }
  DB::transaction(function() use($tables){
   foreach($tables as $table) DB::table($table)->delete();
   app(NlpSeeder::class)->run();
   app(NeraImobRebuildSeeder::class)->run();
  });
  $this->info('Reconstrução concluída.'); return self::SUCCESS;
 }
}
