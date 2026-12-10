<?php

namespace App\Http\Requests\Marketing;

use App\Services\Marketing\ContenuEmail;
use Illuminate\Foundation\Http\FormRequest;

class CampagneContenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // HTML de l'éditeur nettoyé avant validation (balises non autorisées retirées).
        $this->merge(['contenu_html' => ContenuEmail::nettoyer($this->input('contenu_html'))]);
    }

    public function rules(): array
    {
        return [
            'contenu_html' => ['required', 'string', 'max:500000'],
        ];
    }

    public function messages(): array
    {
        return [
            'contenu_html.required' => 'Le contenu de l\'e-mail est vide.',
            'contenu_html.max' => 'Le contenu est trop long.',
        ];
    }
}
