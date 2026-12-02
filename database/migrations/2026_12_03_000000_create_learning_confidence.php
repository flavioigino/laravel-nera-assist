<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('learning_confidence',function(Blueprint $t){$t->string('scope_key',64)->primary();$t->unsignedInteger('installations');$t->unsignedInteger('negative');$t->decimal('penalty',4,3);$t->timestamp('expires_at')->index();});}
 public function down(): void {Schema::dropIfExists('learning_confidence');}
};
