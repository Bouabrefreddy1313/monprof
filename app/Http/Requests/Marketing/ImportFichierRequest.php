<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

class ImportFichierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fichier' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx', 'extensions:csv,xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'fichier.required' => 'Choisissez un fichier CSV ou Excel (.xlsx).',
            'fichier.file' => 'Le fichier n\'a pas pu être envoyé. Réessayez.',
            'fichier.uploaded' => 'Le fichier n\'a pas pu être envoyé (5 Mo maximum).',
            'fichier.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
            'fichier.mimes' => 'Seuls les fichiers CSV et Excel (.xlsx) sont acceptés.',
            'fichier.extensions' => 'Seuls les fichiers .csv et .xlsx sont acceptés.',
        ];
    }
}
