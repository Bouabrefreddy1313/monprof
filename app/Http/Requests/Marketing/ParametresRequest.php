<?php

namespace App\Http\Requests\Marketing;

use App\Services\Marketing\Parametres;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ParametresRequest extends FormRequest
{
    /** Seuls les administrateurs modifient les paramètres d'envoi. */
    public function authorize(): bool
    {
        return (bool) $this->user('marketing')?->estAdmin();
    }

    public function rules(): array
    {
        $regles = [];
        foreach (Parametres::DEFINITIONS as $cle => $definition) {
            $regles[$cle] = ['required', 'integer', 'min:' . $definition['min'], 'max:' . $definition['max']];
        }

        return $regles;
    }

    public function messages(): array
    {
        $messages = [];
        foreach (Parametres::DEFINITIONS as $cle => $definition) {
            $nom = mb_strtolower($definition['libelle']);
            $messages["{$cle}.required"] = "Le champ « {$nom} » est obligatoire.";
            $messages["{$cle}.integer"] = "Le champ « {$nom} » doit être un nombre entier.";
            $messages["{$cle}.min"] = "Le champ « {$nom} » doit être d'au moins :min.";
            $messages["{$cle}.max"] = "Le champ « {$nom} » ne peut pas dépasser :max.";
        }

        return $messages;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            redirect()->route('marketing.settings.index')
                ->with('erreur', 'Seul un administrateur peut modifier les paramètres d\'envoi.')
        );
    }
}
