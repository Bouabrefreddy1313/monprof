<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\EtapeTunnel;
use App\Services\Marketing\ModelesTunnel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Contenu d'une page de tunnel. Les règles sont générées à partir des champs du modèle (ModelesTunnel).
 */
class EtapeTunnelRequest extends FormRequest
{
    private const IMAGE = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) ($this->input('slug') ?: $this->input('nom')))]);
    }

    private function etape(): EtapeTunnel
    {
        return $this->route('etape');
    }

    public function rules(): array
    {
        $etape = $this->etape();
        $modele = in_array($this->input('modele'), ['A', 'B'], true) ? $this->input('modele') : $etape->modele;

        $regles = [
            'nom' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('mkt_funnel_steps', 'slug')->where('funnel_id', $etape->funnel_id)->ignore($etape->id)],
            'modele' => ['required', Rule::in(array_keys(ModelesTunnel::MODELES[$etape->type] ?? []))],
            'meta_titre' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'contenu.couleur_bouton' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'fichiers.image_partage' => self::IMAGE,
        ];

        foreach (ModelesTunnel::champsAPlat($etape->type, $modele) as $cle => $champ) {
            if ($champ['type'] === 'repeteur') {
                $regles["contenu.$cle"] = ['nullable', 'array', 'max:30'];
                foreach ($champ['champs'] as $sous => $def) {
                    $regles["contenu.$cle.*.$sous"] = $this->regle($def['type']);
                    if ($def['type'] === 'image') {
                        $regles["fichiers_rep.$cle.*.$sous"] = self::IMAGE;
                    }
                }
            } elseif ($champ['type'] === 'liste') {
                $regles["contenu.$cle"] = ['nullable', 'array', 'max:20'];
                $regles["contenu.$cle.*"] = ['nullable', 'string', 'max:255'];
            } elseif ($champ['type'] === 'image') {
                $regles["fichiers.$cle"] = self::IMAGE;
                $regles["contenu.$cle"] = ['nullable', 'string', 'max:255'];
            } else {
                $regles["contenu.$cle"] = $this->regle($champ['type']);
            }
        }

        if ($etape->type === 'capture') {
            $regles += [
                'contenu.reglages.champs' => ['array'],
                'contenu.reglages.champs.*' => ['in:masque,facultatif,obligatoire'],
                'contenu.reglages.consentement_texte' => ['required', 'string', 'max:500'],
                'tags' => ['nullable', 'array'],
                'tags.*' => ['integer', 'exists:mkt_tags,id'],
                'sequence_id' => ['nullable', 'integer', 'exists:mkt_sequences,id'],
            ];
        }

        if ($etape->type === 'vente') {
            $regles += [
                'contenu.reglages.action' => ['required', 'in:suivante,url,whatsapp'],
                'contenu.reglages.action_url' => ['nullable', 'required_if:contenu.reglages.action,url', 'url', 'max:2000'],
                'contenu.reglages.whatsapp_numero' => ['nullable', 'required_if:contenu.reglages.action,whatsapp', 'regex:/^\+?[0-9 ]{8,20}$/'],
                'contenu.reglages.whatsapp_message' => ['nullable', 'string', 'max:500'],
            ];
        }

        return $regles;
    }

    private function regle(string $type): array
    {
        return match ($type) {
            'textarea' => ['nullable', 'string', 'max:3000'],
            'riche' => ['nullable', 'string', 'max:20000'],
            'url', 'video' => ['nullable', 'url', 'max:2000'],
            'image' => ['nullable', 'string', 'max:255'],
            default => ['nullable', 'string', 'max:255'],
        };
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $modele = in_array($this->input('modele'), ['A', 'B'], true) ? $this->input('modele') : $this->etape()->modele;
            foreach (ModelesTunnel::champsAPlat($this->etape()->type, $modele) as $cle => $champ) {
                $valeur = $this->input("contenu.$cle");
                if ($champ['type'] === 'video' && $valeur && ! ModelesTunnel::idYoutube($valeur)) {
                    $validator->errors()->add("contenu.$cle", 'Ce lien n\'est pas une vidéo YouTube.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'required_if' => 'Le champ « :attribute » est obligatoire pour ce choix.',
            'string' => 'Le champ « :attribute » n\'est pas valide.',
            'max.string' => 'Le champ « :attribute » ne peut pas dépasser :max caractères.',
            'max.array' => 'Trop d\'éléments dans « :attribute » (:max maximum).',
            'max.file' => 'L\'image « :attribute » ne doit pas dépasser 5 Mo.',
            'url' => 'Le champ « :attribute » doit être un lien complet (https://…).',
            'image' => 'Le fichier « :attribute » doit être une image.',
            'mimes' => 'L\'image « :attribute » doit être au format JPG, PNG ou WebP.',
            'regex' => 'Le format du champ « :attribute » n\'est pas valide.',
            'in' => 'Le choix « :attribute » n\'est pas valide.',
            'exists' => 'Un élément choisi dans « :attribute » n\'existe plus.',
            'slug.unique' => 'Une autre page de ce tunnel utilise déjà cette adresse.',
            'contenu.couleur_bouton.regex' => 'La couleur du bouton doit être au format #RRGGBB.',
            'contenu.reglages.whatsapp_numero.regex' => 'Le numéro WhatsApp doit contenir l\'indicatif et uniquement des chiffres, ex. 2250707070707.',
        ];
    }

    public function attributes(): array
    {
        $etape = $this->etape();
        $modele = in_array($this->input('modele'), ['A', 'B'], true) ? $this->input('modele') : $etape->modele;
        $noms = [
            'nom' => 'Nom de la page',
            'slug' => 'Adresse de la page',
            'modele' => 'Modèle',
            'meta_titre' => 'Titre pour Google et le partage',
            'meta_description' => 'Description pour Google et le partage',
            'fichiers.image_partage' => 'Image de partage',
            'contenu.reglages.consentement_texte' => 'Texte de consentement',
            'contenu.reglages.action' => 'Action du bouton',
            'contenu.reglages.action_url' => 'Lien du bouton',
            'contenu.reglages.whatsapp_numero' => 'Numéro WhatsApp',
            'tags.*' => 'Tags',
            'sequence_id' => 'Séquence',
        ];

        foreach (ModelesTunnel::champsAPlat($etape->type, $modele) as $cle => $champ) {
            $noms["contenu.$cle"] = $champ['libelle'];
            $noms["fichiers.$cle"] = $champ['libelle'];
            $noms["contenu.$cle.*"] = $champ['libelle'];
            foreach ($champ['champs'] ?? [] as $sous => $def) {
                $noms["contenu.$cle.*.$sous"] = $def['libelle'] . ' (' . mb_strtolower($champ['libelle']) . ')';
                $noms["fichiers_rep.$cle.*.$sous"] = $def['libelle'] . ' (' . mb_strtolower($champ['libelle']) . ')';
            }
        }

        return $noms;
    }
}
