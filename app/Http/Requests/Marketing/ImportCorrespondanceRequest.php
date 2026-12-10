<?php

namespace App\Http\Requests\Marketing;

use App\Services\Marketing\ImportContacts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ImportCorrespondanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'colonnes' => ['required', 'array'],
            'colonnes.*' => ['required', 'in:' . implode(',', array_keys(ImportContacts::CHAMPS))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $choix = array_count_values((array) $this->input('colonnes', []));

            if (($choix['email'] ?? 0) === 0) {
                $validator->errors()->add('colonnes', 'Indiquez la colonne qui contient l\'adresse e-mail : elle est obligatoire.');
            }

            foreach ($choix as $champ => $nombre) {
                if ($nombre > 1 && ! in_array($champ, ['custom', 'ignorer'], true)) {
                    $validator->errors()->add('colonnes', 'Le champ « ' . ImportContacts::CHAMPS[$champ] . ' » est choisi pour plusieurs colonnes.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'colonnes.required' => 'Choisissez un champ pour chaque colonne.',
            'colonnes.*.required' => 'Choisissez un champ pour chaque colonne.',
            'colonnes.*.in' => 'Un des champs choisis n\'existe pas.',
        ];
    }
}
