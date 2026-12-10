<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\Sequence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SequenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Un seul champ « declencheur_id » selon le déclencheur choisi (tag ou liste).
        $this->merge([
            'declencheur_id' => match ($this->input('declencheur')) {
                'tag_ajoute' => $this->input('tag_id'),
                'inscription_liste' => $this->input('liste_id'),
                'formulaire_tunnel' => $this->input('etape_tunnel_id'),
                default => null,
            },
        ]);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'declencheur' => ['required', Rule::in(array_keys(Sequence::DECLENCHEURS))],
            'declencheur_id' => [
                'nullable', 'integer',
                Rule::requiredIf(in_array($this->input('declencheur'), ['tag_ajoute', 'inscription_liste', 'formulaire_tunnel'], true)),
                match ($this->input('declencheur')) {
                    'inscription_liste' => 'exists:mkt_lists,id',
                    'formulaire_tunnel' => Rule::exists('mkt_funnel_steps', 'id')->where('type', 'capture'),
                    default => 'exists:mkt_tags,id',
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Donnez un nom à la séquence.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'description.max' => 'La description ne peut pas dépasser 1 000 caractères.',
            'declencheur.required' => 'Choisissez un déclencheur.',
            'declencheur.in' => 'Ce déclencheur n\'existe pas.',
            'declencheur_id.required' => match ($this->input('declencheur')) {
                'inscription_liste' => 'Choisissez la liste qui déclenche la séquence.',
                'formulaire_tunnel' => 'Choisissez la page de capture qui déclenche la séquence.',
                default => 'Choisissez le tag qui déclenche la séquence.',
            },
            'declencheur_id.exists' => 'Ce tag, cette liste ou cette page n\'existe plus.',
        ];
    }

    /** Données à enregistrer. */
    public function donnees(): array
    {
        return $this->safe()->only(['nom', 'description', 'declencheur', 'declencheur_id']);
    }
}
