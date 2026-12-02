<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 foreach (['vocabulary','synonyms','dictionary_entries','stop_words','abbreviations','spelling_corrections','intents','intent_patterns'] as $table) {
 Schema::create($table,function(Blueprint $t){$t->id();$t->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();$t->string('term',190);$t->text('value')->nullable();$t->boolean('is_active')->default(true);$t->timestamps();$t->index(['product_id','is_active']);$t->index('term');});
 }
 }
 public function down(): void {foreach (['intent_patterns','intents','spelling_corrections','abbreviations','stop_words','dictionary_entries','synonyms','vocabulary'] as $table) Schema::dropIfExists($table);}
};
