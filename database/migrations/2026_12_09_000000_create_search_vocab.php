<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Vocabulário bruto (tokens canônicos, sem radical) usado na correção de digitação.
        Schema::create('nera_index_vocab', function (Blueprint $t) {
            $t->string('term', 64);
            $t->unsignedBigInteger('article_id');
            $t->primary(['term', 'article_id']);
            $t->index('article_id');
            $t->foreign('article_id')->references('id')->on('knowledge_articles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nera_index_vocab');
    }
};
