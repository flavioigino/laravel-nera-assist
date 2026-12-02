<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('installations', function(Blueprint $t){$t->id();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->string('name');$t->string('token_hash',64)->unique();$t->boolean('is_active')->default(true);$t->timestamps();});
  Schema::create('conversations', function(Blueprint $t){$t->uuid('id')->primary();$t->foreignId('installation_id')->constrained()->restrictOnDelete();$t->timestamps();});
  Schema::create('conversation_messages', function(Blueprint $t){$t->uuid('id')->primary();$t->foreignUuid('conversation_id')->constrained()->cascadeOnDelete();$t->text('question');$t->text('answer')->nullable();$t->string('status',20);$t->unsignedBigInteger('article_id')->nullable();$t->boolean('helpful')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('conversation_messages');Schema::dropIfExists('conversations');Schema::dropIfExists('installations');}
};
