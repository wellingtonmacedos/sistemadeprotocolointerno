<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representação JSON de uma proposição para a API do gabinete.
 */
class PropositionResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'official_number' => $this->official_number,
            'number' => $this->number,
            'year' => $this->year,
            'modality' => $this->modality->value,
            'modality_label' => $this->modality->label(),
            'origin' => $this->origin->value,
            'title' => $this->title,
            'ementa' => $this->ementa,
            'text' => $this->text,
            'justification' => $this->justification,
            'addressee' => $this->addressee,
            'observations' => $this->observations,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'author' => $this->whenLoaded('author', fn () => $this->author ? [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ] : null),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'registered_at' => $this->registered_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'links' => [
                'self' => route('api.propositions.show', $this->id),
            ],
        ];
    }
}
