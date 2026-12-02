<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('conversation_messages', function(Blueprint $t){
   $t->unsignedBigInteger('learning_product_id')->nullable();
   $t->unsignedBigInteger('learning_module_id')->nullable();
   $t->string('learning_version',100)->nullable();
   $t->decimal('learning_score',7,6)->nullable();
   $t->decimal('learning_margin',7,6)->nullable();
   $t->json('learning_candidates')->nullable();
   $t->boolean('learning_truncated')->nullable();
   $t->timestamp('learning_captured_at')->nullable();
   $t->timestamp('learning_feedback_at')->nullable();
  });
  Schema::create('learning_runs',function(Blueprint $t){$t->id();$t->unsignedInteger('sample_size');$t->unsignedInteger('days');$t->json('summary');$t->timestamps();});
 }
 public function down(): void {
  Schema::dropIfExists('learning_runs');
  Schema::table('conversation_messages',fn(Blueprint $t)=>$t->dropColumn(['learning_product_id','learning_module_id','learning_version','learning_score','learning_margin','learning_candidates','learning_truncated','learning_captured_at','learning_feedback_at']));
 }
};
