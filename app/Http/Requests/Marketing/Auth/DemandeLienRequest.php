<?php

namespace App\Http\Requests\Marketing\Auth;

use Illuminate\Foundation\Http\FormRequest;

class DemandeLienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Veuillez saisir votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
        ];
    }
}
