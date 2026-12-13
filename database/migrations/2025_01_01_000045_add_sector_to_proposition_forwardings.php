<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encaminhamento de proposições passa a aceitar setor OU comissão como destino
 * (mesmo modelo dos protocolos). Por isso `commission_id` deixa de ser
 * obrigatório e `sector_id` é adicionado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposition_forwardings', function (Blueprint $table) {
            $table->foreignId('sector_id')
                ->nullable()
                ->after('commission_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->index('sector_id', 'proposition_forwardings_sector_idx');
        });

        Schema::table('proposition_forwardings', function (Blueprint $table) {
            $table->foreignId('commission_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('proposition_forwardings', function (Blueprint $table) {
            $table->dropIndex('proposition_forwardings_sector_idx');
            $table->dropConstrainedForeignId('sector_id');
        });
    }
};
