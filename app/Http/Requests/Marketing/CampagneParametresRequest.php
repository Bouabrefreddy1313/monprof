<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

class CampagneParametresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'objet' => ['required', 'string', 'max:255'],
            'preheader' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Donnez un nom interne à la campagne.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'objet.required' => 'L\'objet de l\'e-mail est obligatoire.',
            'objet.max' => 'L\'objet ne peut pas dépasser 255 caractères.',
            'preheader.max' => 'Le texte d\'aperçu ne peut pas dépasser 255 caractères.',
        ];
    }
}
