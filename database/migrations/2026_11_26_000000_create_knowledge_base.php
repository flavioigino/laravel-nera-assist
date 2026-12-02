<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('products',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->timestamps();});
 Schema::create('product_modules',function(Blueprint $t){$t->id();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->string('name');$t->timestamps();$t->unique(['product_id','name']);});
 Schema::create('knowledge_categories',function(Blueprint $t){$t->id();$t->foreignId('product_module_id')->constrained()->restrictOnDelete();$t->string('name');$t->timestamps();$t->unique(['product_module_id','name']);});
 Schema::create('knowledge_tags',function(Blueprint $t){$t->id();$t->string('name')->unique();$t->timestamps();});
 Schema::create('knowledge_articles',function(Blueprint $t){$t->id();$t->foreignId('knowledge_category_id')->constrained()->restrictOnDelete();$t->string('title');$t->longText('answer');$t->string('status')->default('draft');$t->unsignedTinyInteger('priority')->default(0);$t->string('version')->nullable();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->timestamps();$t->index(['knowledge_category_id','status']);});
 foreach(['knowledge_questions','knowledge_keywords'] as $table) Schema::create($table,function(Blueprint $t){$t->id();$t->foreignId('knowledge_article_id')->constrained()->cascadeOnDelete();$t->string('text');$t->timestamps();});
 Schema::create('knowledge_article_tag',function(Blueprint $t){$t->foreignId('knowledge_article_id')->constrained()->cascadeOnDelete();$t->foreignId('knowledge_tag_id')->constrained()->restrictOnDelete();$t->primary(['knowledge_article_id','knowledge_tag_id']);});
 Schema::create('knowledge_revisions',function(Blueprint $t){$t->id();$t->foreignId('knowledge_article_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->json('snapshot');$t->timestamps();});
 if(in_array(Schema::getConnection()->getDriverName(),['mysql','mariadb'])) {Schema::table('knowledge_articles',fn(Blueprint $t)=>$t->fullText(['title','answer']));Schema::table('knowledge_questions',fn(Blueprint $t)=>$t->fullText('text'));}
 }
 public function down(): void {foreach(['knowledge_revisions','knowledge_article_tag','knowledge_keywords','knowledge_questions','knowledge_articles','knowledge_tags','knowledge_categories','product_modules','products'] as $table) Schema::dropIfExists($table);}
};
