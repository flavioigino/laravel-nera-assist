<?php

namespace App\Console\Commands;

use App\Services\Search\Bm25Indexer;
use Illuminate\Console\Command;

class IndexSearch extends Command
{
    protected $signature = 'nera:index {--force : Reindexa todos os artigos, mesmo os que não mudaram}';
    protected $description = 'Constrói/atualiza o índice de busca local (BM25)';

    public function handle(Bm25Indexer $indexer): int
    {
        $s = $indexer->rebuild((bool) $this->option('force'));
        $this->info("Indexados: {$s['indexed']} | Sem mudança: {$s['skipped']} | Removidos: {$s['removed']}");

        return self::SUCCESS;
    }
}
