<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout d'un tag aux destinataires qui ont ouvert ou cliqué.
 */
class CampagneTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'segment' => ['required', 'in:ouverts,cliques'],
            'tag_id' => ['required', 'integer', 'exists:mkt_tags,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'segment.required' => 'Choisissez les destinataires concernés.',
            'segment.in' => 'Ce choix n\'existe pas.',
            'tag_id.required' => 'Choisissez un tag.',
            'tag_id.exists' => 'Ce tag n\'existe plus.',
        ];
    }
}
