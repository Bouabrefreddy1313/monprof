<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

class CampagneLancementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quand' => ['required', 'in:maintenant,programmer'],
            // Heure d'Abidjan : convertie et bornée (pas dans le passé, 6 mois au plus) dans le contrôleur
            'programmee_le' => ['required_if:quand,programmer', 'nullable', 'date_format:Y-m-d\TH:i'],
            'depassement' => ['nullable', 'in:etaler,limiter'],
            'repeter' => ['nullable', 'boolean'],
            'frequence' => ['nullable', 'required_if:repeter,1', 'in:semaine,mois'],
            'fin_recurrence' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'quand.required' => 'Choisissez quand envoyer la campagne.',
            'quand.in' => 'Ce choix n\'existe pas.',
            'programmee_le.required_if' => 'Indiquez la date et l\'heure d\'envoi.',
            'programmee_le.date_format' => 'Cette date n\'est pas valide.',
            'frequence.required_if' => 'Choisissez la fréquence de répétition.',
            'frequence.in' => 'Cette fréquence n\'existe pas.',
            'fin_recurrence.date_format' => 'La date de fin n\'est pas valide.',
            'depassement.in' => 'Ce choix n\'existe pas.',
        ];
    }
}
