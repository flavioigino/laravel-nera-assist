<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Vocabulário e ajustes de compreensão são do PRODUTO (Nera Imob, outro sistema...), não do motor.
        Schema::table('products', function (Blueprint $t) {
            $t->json('nlp_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn('nlp_settings');
        });
    }
};
