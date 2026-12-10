<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Nouvel ordre des étapes après un glisser-déposer (liste des ids dans l'ordre).
 */
class OrdreEtapesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ordre' => ['required', 'array', 'min:1'],
            'ordre.*' => ['integer', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $attendus = $this->route('sequence')->etapes()->pluck('id')->sort()->values()->all();
            $recus = collect($this->input('ordre', []))->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($attendus !== $recus) {
                $validator->errors()->add('ordre', 'Les étapes ont changé entre-temps : rechargez la page.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'ordre.required' => 'Ordre des étapes manquant.',
            'ordre.*.distinct' => 'Une étape apparaît deux fois.',
        ];
    }
}
