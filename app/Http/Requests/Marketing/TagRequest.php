<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagRequest extends FormRequest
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
            'nom' => ['required', 'string', 'max:100', Rule::unique('mkt_tags', 'nom')->ignore($this->route('tag')?->id)],
            'couleur' => ['required', Rule::in(array_keys(Tag::COULEURS))],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du tag est obligatoire.',
            'nom.max' => 'Le nom du tag ne peut pas dépasser 100 caractères.',
            'nom.unique' => 'Un tag porte déjà ce nom.',
            'couleur.required' => 'Choisissez une couleur.',
            'couleur.in' => 'Cette couleur n\'est pas disponible.',
        ];
    }
}
