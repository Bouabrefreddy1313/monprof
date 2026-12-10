<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TunnelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) ($this->input('slug') ?: $this->input('nom')))]);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('mkt_funnels', 'slug')->ignore($this->route('tunnel')?->id)],
            'etapes_de_base' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Donnez un nom au tunnel.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'slug.required' => 'Indiquez l\'adresse du tunnel.',
            'slug.max' => 'L\'adresse ne peut pas dépasser 120 caractères.',
            'slug.unique' => 'Un autre tunnel utilise déjà cette adresse.',
        ];
    }
}
