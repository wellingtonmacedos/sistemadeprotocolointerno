<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Destinatário do documento (bloco "Ao Excelentíssimo Senhor / Nome / Cargo")
 * na proposição e o valor sugerido nos modelos de proposição.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propositions', function (Blueprint $table) {
            $table->text('addressee')->nullable()->after('justification');
        });

        Schema::table('proposition_templates', function (Blueprint $table) {
            $table->text('addressee')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('propositions', function (Blueprint $table) {
            $table->dropColumn('addressee');
        });

        Schema::table('proposition_templates', function (Blueprint $table) {
            $table->dropColumn('addressee');
        });
    }
};
