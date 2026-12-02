<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nera_index_docs', function (Blueprint $t) {
            $t->unsignedBigInteger('article_id')->primary();
            $t->float('doc_len');
            $t->string('fingerprint', 64);
            $t->timestamp('indexed_at')->nullable();
            $t->foreign('article_id')->references('id')->on('knowledge_articles')->cascadeOnDelete();
        });
        Schema::create('nera_index_postings', function (Blueprint $t) {
            $t->string('term', 64);
            $t->unsignedBigInteger('article_id');
            $t->float('tf');
            $t->primary(['term', 'article_id']);
            $t->index('article_id');
            $t->foreign('article_id')->references('id')->on('knowledge_articles')->cascadeOnDelete();
        });
        // Remove o índice do antigo motor baseado em modelo de terceiros.
        Schema::dropIfExists('nera_cognition_index');
    }

    public function down(): void
    {
        Schema::dropIfExists('nera_index_postings');
        Schema::dropIfExists('nera_index_docs');
    }
};
