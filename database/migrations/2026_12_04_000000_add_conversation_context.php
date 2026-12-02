<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('conversations',fn(Blueprint $t)=>$t->json('assist_context')->nullable());Schema::table('knowledge_articles',fn(Blueprint $t)=>$t->json('conversation_content')->nullable());}
 public function down(): void {Schema::table('conversations',fn(Blueprint $t)=>$t->dropColumn('assist_context'));Schema::table('knowledge_articles',fn(Blueprint $t)=>$t->dropColumn('conversation_content'));}
};
