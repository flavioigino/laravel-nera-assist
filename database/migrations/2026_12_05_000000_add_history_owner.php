<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up():void { Schema::table('conversations',function(Blueprint $t){$t->string('history_owner',64)->nullable();$t->string('history_title',100)->nullable();$t->timestamp('history_archived_at')->nullable();$t->timestamp('history_deleted_at')->nullable();$t->index(['installation_id','history_owner','updated_at'],'conv_history_idx');}); } public function down():void { Schema::table('conversations',function(Blueprint $t){$t->dropIndex('conv_history_idx');$t->dropColumn(['history_owner','history_title','history_archived_at','history_deleted_at']);}); } };
