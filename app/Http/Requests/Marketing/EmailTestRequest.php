<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

class EmailTestRequest extends FormRequest
{
    /** Formulaire concerné, pour rouvrir la bonne zone en cas d'erreur. */
    protected $errorBag = 'test';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email_test' => ['required', 'email', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'email_test.required' => 'Indiquez l\'adresse qui doit recevoir l\'e-mail de test.',
            'email_test.email' => 'Cette adresse e-mail n\'est pas valide.',
            'email_test.max' => 'Cette adresse e-mail est trop longue.',
        ];
    }
}
