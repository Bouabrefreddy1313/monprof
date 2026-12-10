<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Inscription manuelle d'un contact à une séquence (fiche contact).
 */
class InscriptionSequenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sequence_id' => ['required', 'integer', Rule::exists('mkt_sequences', 'id')->where('actif', true)],
        ];
    }

    public function messages(): array
    {
        return [
            'sequence_id.required' => 'Choisissez une séquence.',
            'sequence_id.exists' => 'Cette séquence n\'existe plus ou n\'est pas active.',
        ];
    }
}
