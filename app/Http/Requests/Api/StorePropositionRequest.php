<?php

namespace App\Http\Requests\Api;

use App\Enums\PropositionModality;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da criação/edição de proposições pela API do gabinete.
 * A Câmara e a autoria (vereador) NÃO vêm no corpo: são derivadas do token.
 */
class StorePropositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'modality' => ['required', Rule::in(array_keys(PropositionModality::options()))],
            'title' => ['required', 'string', 'max:255'],
            'ementa' => ['required', 'string'],
            'text' => ['nullable', 'string'],
            'justification' => ['nullable', 'string'],
            'addressee' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
            'coauthor_ids' => ['nullable', 'array'],
            'coauthor_ids.*' => [Tenant::scopedExists('councilors')],
        ];
    }
}
