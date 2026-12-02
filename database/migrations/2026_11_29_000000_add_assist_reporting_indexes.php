<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('conversation_messages',function(Blueprint $t){$t->index(['created_at','status'],'assist_msg_date_status');$t->index('article_id','assist_msg_article');});Schema::table('conversations',fn(Blueprint $t)=>$t->index('updated_at','assist_conv_updated'));}
 public function down(): void {Schema::table('conversation_messages',function(Blueprint $t){$t->dropIndex('assist_msg_date_status');$t->dropIndex('assist_msg_article');});Schema::table('conversations',fn(Blueprint $t)=>$t->dropIndex('assist_conv_updated'));}
};
