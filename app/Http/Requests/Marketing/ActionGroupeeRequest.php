<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActionGroupeeRequest extends FormRequest
{
    public const ACTIONS = ['ajouter_tag', 'retirer_tag', 'ajouter_liste', 'retirer_liste', 'inscrire_sequence', 'supprimer', 'exporter'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:' . implode(',', self::ACTIONS)],
            'ids' => ['required', 'array', 'min:1', 'max:5000'],
            'ids.*' => ['integer'],
            'tag_id' => ['required_if:action,ajouter_tag,retirer_tag', 'nullable', 'integer', 'exists:mkt_tags,id'],
            'liste_id' => ['required_if:action,ajouter_liste,retirer_liste', 'nullable', 'integer', 'exists:mkt_lists,id'],
            'sequence_id' => ['required_if:action,inscrire_sequence', 'nullable', 'integer', Rule::exists('mkt_sequences', 'id')->where('actif', true)],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Choisissez une action.',
            'action.in' => 'Cette action n\'existe pas.',
            'ids.required' => 'Sélectionnez au moins un contact.',
            'ids.min' => 'Sélectionnez au moins un contact.',
            'ids.max' => '5 000 contacts maximum par action.',
            'tag_id.required_if' => 'Choisissez un tag.',
            'tag_id.exists' => 'Ce tag n\'existe plus.',
            'liste_id.required_if' => 'Choisissez une liste.',
            'liste_id.exists' => 'Cette liste n\'existe plus.',
            'sequence_id.required_if' => 'Choisissez une séquence.',
            'sequence_id.exists' => 'Cette séquence n\'existe plus ou n\'est pas active.',
        ];
    }
}
