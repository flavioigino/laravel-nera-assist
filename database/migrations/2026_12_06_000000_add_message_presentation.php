<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('conversation_messages',fn(Blueprint $t)=>$t->text('presentation')->nullable()); }
 public function down(): void { Schema::table('conversation_messages',fn(Blueprint $t)=>$t->dropColumn('presentation')); }
};
