<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout d'un tag ou d'une liste depuis la fiche d'un contact.
 */
class AssociationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tag_id' => ['required_without:liste_id', 'nullable', 'integer', 'exists:mkt_tags,id'],
            'liste_id' => ['required_without:tag_id', 'nullable', 'integer', 'exists:mkt_lists,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'tag_id.required_without' => 'Choisissez un tag.',
            'tag_id.exists' => 'Ce tag n\'existe plus.',
            'liste_id.required_without' => 'Choisissez une liste.',
            'liste_id.exists' => 'Cette liste n\'existe plus.',
        ];
    }
}
