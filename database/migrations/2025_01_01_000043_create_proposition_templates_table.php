<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelos de proposição: estrutura pronta (ementa/texto/justificativa) por
 * modalidade, usada para gerar uma nova proposição a partir de um modelo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposition_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // modalidade sugerida (pode ficar vazia: modelo serve a qualquer tipo)
            $table->string('modality')->nullable();
            $table->string('title')->nullable();
            $table->text('ementa')->nullable();
            $table->longText('text')->nullable();
            $table->longText('justification')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposition_templates');
    }
};
