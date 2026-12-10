<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\EtapeTunnel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NouvelleEtapeTunnelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(EtapeTunnel::TYPES_ACTIFS)],
            'nom' => ['required', 'string', 'max:255'],
            'modele' => ['required', 'in:A,B'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Choisissez le type de page.',
            'type.in' => 'Ce type de page n\'est pas encore disponible.',
            'nom.required' => 'Donnez un nom à la page.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'modele.required' => 'Choisissez un modèle.',
            'modele.in' => 'Ce modèle n\'existe pas.',
        ];
    }
}
