<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('learning_revisions',function(Blueprint $t){$t->id();$t->foreignId('suggestion_id')->constrained('learning_suggestions')->restrictOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('action',30);$t->json('snapshot');$t->timestamps();});}
 public function down(): void {Schema::dropIfExists('learning_revisions');}
};
