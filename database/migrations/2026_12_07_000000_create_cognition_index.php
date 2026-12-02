<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::create('nera_cognition_index',function(Blueprint $t){$t->unsignedBigInteger('article_id')->primary();$t->string('fingerprint',64);$t->longText('payload');}); }
 public function down():void {Schema::dropIfExists('nera_cognition_index');}
};
