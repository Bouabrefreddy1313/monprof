<?php

namespace App\Http\Requests\Marketing;

use App\Services\Marketing\ContenuEmail;
use Illuminate\Foundation\Http\FormRequest;

class EtapeSequenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['contenu_html' => ContenuEmail::nettoyer($this->input('contenu_html'))]);
    }

    public function rules(): array
    {
        return [
            'delai_jours' => ['required', 'integer', 'min:0', 'max:365'],
            'heure_envoi' => ['required', 'date_format:H:i'],
            'objet' => ['required', 'string', 'max:255'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'contenu_html' => ['required', 'string', 'max:500000'],
        ];
    }

    public function messages(): array
    {
        return [
            'delai_jours.required' => 'Indiquez le délai en jours (0 = le jour de l\'inscription).',
            'delai_jours.integer' => 'Le délai doit être un nombre entier de jours.',
            'delai_jours.min' => 'Le délai ne peut pas être négatif.',
            'delai_jours.max' => 'Le délai ne peut pas dépasser 365 jours.',
            'heure_envoi.required' => 'Indiquez l\'heure d\'envoi.',
            'heure_envoi.date_format' => 'L\'heure doit être au format HH:MM, par exemple 09:00.',
            'objet.required' => 'L\'objet de l\'e-mail est obligatoire.',
            'objet.max' => 'L\'objet ne peut pas dépasser 255 caractères.',
            'preheader.max' => 'Le texte d\'aperçu ne peut pas dépasser 255 caractères.',
            'contenu_html.required' => 'Le contenu de l\'e-mail est vide.',
            'contenu_html.max' => 'Le contenu est trop long.',
        ];
    }

    public function donnees(): array
    {
        $donnees = $this->validated();
        $donnees['contenu_texte'] = ContenuEmail::texte($donnees['contenu_html']);

        return $donnees;
    }
}
