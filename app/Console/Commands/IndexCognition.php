<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\KnowledgeArticle;
use App\Services\Cognition\CognitiveEngine;
class IndexCognition extends Command {protected $signature='nera:cognition-index';protected $description='Build local semantic index';public function handle(CognitiveEngine $engine):int {foreach(KnowledgeArticle::where('status','published')->cursor() as $article){$engine->index($article);$this->line((string)$article->id);}return 0;}}
