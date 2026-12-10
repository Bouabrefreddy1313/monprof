<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CampagneCiblageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tous' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:mkt_tags,id'],
            'listes' => ['nullable', 'array'],
            'listes.*' => ['integer', 'exists:mkt_lists,id'],
            'exclure_tags' => ['nullable', 'array'],
            'exclure_tags.*' => ['integer', 'exists:mkt_tags,id'],
            'exclure_listes' => ['nullable', 'array'],
            'exclure_listes.*' => ['integer', 'exists:mkt_lists,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->boolean('tous') && empty($this->input('tags')) && empty($this->input('listes'))) {
                $validator->errors()->add('tags', 'Choisissez au moins un tag ou une liste à inclure, ou « Tous les contacts abonnés ».');
            }
        });
    }

    public function messages(): array
    {
        return [
            '*.*.exists' => 'Un des tags ou une des listes choisis n\'existe plus.',
        ];
    }

    /** Ciblage normalisé à enregistrer sur la campagne. */
    public function ciblage(): array
    {
        $ids = fn (string $cle) => array_values(array_unique(array_map('intval', $this->validated($cle) ?? [])));

        return [
            'tous' => $this->boolean('tous'),
            'tags' => $ids('tags'),
            'listes' => $ids('listes'),
            'exclure_tags' => $ids('exclure_tags'),
            'exclure_listes' => $ids('exclure_listes'),
        ];
    }
}
