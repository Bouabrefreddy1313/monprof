<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\Import;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // « Nouveaux tags » : noms séparés par des virgules.
        $nouveaux = collect(explode(',', (string) $this->input('nouveaux_tags')))
            ->map(fn ($nom) => trim($nom))
            ->filter()
            ->unique(fn ($nom) => mb_strtolower($nom))
            ->values()
            ->all();

        $this->merge(['nouveaux_tags_liste' => $nouveaux]);
    }

    public function rules(): array
    {
        return [
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:mkt_tags,id'],
            'nouveaux_tags' => ['nullable', 'string', 'max:500'],
            'nouveaux_tags_liste.*' => ['string', 'max:100'],
            'listes' => ['nullable', 'array'],
            'listes.*' => ['integer', 'exists:mkt_lists,id'],
            'sequence_id' => ['nullable', 'integer', Rule::exists('mkt_sequences', 'id')->where('actif', true)],
            'doublons' => ['required', Rule::in(array_keys(Import::DOUBLONS))],
            'consentement' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'tags.*.exists' => 'Un des tags choisis n\'existe plus.',
            'nouveaux_tags.max' => 'La liste des nouveaux tags est trop longue.',
            'nouveaux_tags_liste.*.max' => 'Un nom de tag ne peut pas dépasser 100 caractères.',
            'listes.*.exists' => 'Une des listes choisies n\'existe plus.',
            'sequence_id.exists' => 'Cette séquence n\'existe plus ou n\'est pas active.',
            'doublons.required' => 'Indiquez quoi faire des contacts déjà présents.',
            'doublons.in' => 'Ce choix n\'existe pas.',
            'consentement.accepted' => 'Vous devez confirmer que ces contacts ont accepté de recevoir vos e-mails.',
        ];
    }
}
