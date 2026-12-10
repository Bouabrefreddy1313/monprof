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
            'programmee_le' => ['required_if:quand,programmer', 'nullable', 'date', 'after:now'],
            'depassement' => ['nullable', 'in:etaler,limiter'],
        ];
    }

    public function messages(): array
    {
        return [
            'quand.required' => 'Choisissez quand envoyer la campagne.',
            'quand.in' => 'Ce choix n\'existe pas.',
            'programmee_le.required_if' => 'Indiquez la date et l\'heure d\'envoi.',
            'programmee_le.date' => 'Cette date n\'est pas valide.',
            'programmee_le.after' => 'La date d\'envoi doit être dans le futur.',
            'depassement.in' => 'Ce choix n\'existe pas.',
        ];
    }
}
