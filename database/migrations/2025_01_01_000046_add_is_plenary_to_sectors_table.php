<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marca um setor como "Plenário". Toda proposição encaminhada a um setor
 * marcado como Plenário passa a ser visível a todos os vereadores da Câmara
 * (é a matéria que será lida em sessão).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->boolean('is_plenary')->default(false)->after('can_attach');
        });
    }

    public function down(): void
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->dropColumn('is_plenary');
        });
    }
};
