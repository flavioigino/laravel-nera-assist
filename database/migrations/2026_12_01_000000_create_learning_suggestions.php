<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('learning_suggestions',function(Blueprint $t){$t->id();$t->string('fingerprint',64)->unique();$t->unsignedBigInteger('product_id');$t->unsignedBigInteger('module_id')->nullable();$t->string('version',100)->nullable();$t->string('type',30);$t->unsignedBigInteger('article_id')->nullable();$t->json('payload');$t->unsignedInteger('occurrences');$t->unsignedInteger('installations');$t->string('status',20)->default('pending');$t->timestamps();$t->index(['status','type']);});
 }
 public function down(): void {Schema::dropIfExists('learning_suggestions');}
};
