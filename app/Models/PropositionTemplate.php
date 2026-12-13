<?php

namespace App\Models;

use App\Enums\PropositionModality;
use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de proposição: conteúdo padrão (ementa/texto/justificativa) que
 * preenche automaticamente o formulário de nova proposição.
 */
class PropositionTemplate extends Model
{
    use BelongsToInstitution, SoftDeletes;

    protected $fillable = [
        'institution_id', 'name', 'modality', 'title', 'addressee', 'ementa', 'text', 'justification', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'modality' => PropositionModality::class,
            'is_active' => 'boolean',
        ];
    }
}
