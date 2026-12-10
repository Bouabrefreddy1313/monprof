<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nom' => trim((string) $this->input('nom'))]);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:150', Rule::unique('mkt_lists', 'nom')->ignore($this->route('liste')?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la liste est obligatoire.',
            'nom.max' => 'Le nom de la liste ne peut pas dépasser 150 caractères.',
            'nom.unique' => 'Une liste porte déjà ce nom.',
            'description.max' => 'La description ne peut pas dépasser 1 000 caractères.',
        ];
    }
}
