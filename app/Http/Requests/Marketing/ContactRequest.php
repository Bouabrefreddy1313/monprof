<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\Contact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Champs personnalisés : lignes clé / valeur, les lignes vides sont retirées.
        $personnalises = collect($this->input('custom', []))
            ->filter(fn ($ligne) => is_array($ligne) && trim((string) ($ligne['cle'] ?? '')) !== '')
            ->mapWithKeys(fn ($ligne) => [trim($ligne['cle']) => trim((string) ($ligne['valeur'] ?? ''))])
            ->all();

        $this->merge([
            'email' => Contact::normaliserEmail($this->input('email')),
            'custom_fields' => $personnalises,
        ]);
    }

    public function rules(): array
    {
        $contact = $this->route('contact');

        return [
            'email' => ['required', 'email', 'max:191', Rule::unique('mkt_contacts', 'email')->ignore($contact?->id)],
            'prenom' => ['nullable', 'string', 'max:100'],
            'nom' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'entreprise' => ['nullable', 'string', 'max:150'],
            'poste' => ['nullable', 'string', 'max:150'],
            'ville' => ['nullable', 'string', 'max:100'],
            'statut' => ['required', Rule::in(array_keys(Contact::STATUTS))],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:mkt_tags,id'],
            'listes' => ['nullable', 'array'],
            'listes.*' => ['integer', 'exists:mkt_lists,id'],
            'custom_fields' => ['array', 'max:30'],
            'custom_fields.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $contact = $this->route('contact');
            // Seul le contact lui-même peut se réabonner (page de désinscription).
            if ($contact && $contact->statut === 'desabonne' && $this->input('statut') !== 'desabonne') {
                $validator->errors()->add('statut', 'Ce contact s\'est désabonné : seul lui peut se réabonner, depuis le lien de ses e-mails.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
            'email.max' => 'L\'adresse e-mail est trop longue.',
            'email.unique' => 'Un contact existe déjà avec cette adresse (il est peut-être dans les contacts supprimés).',
            '*.max' => 'Ce champ ne peut pas dépasser :max caractères.',
            'statut.required' => 'Choisissez un statut.',
            'statut.in' => 'Ce statut n\'existe pas.',
            'tags.*.exists' => 'Un des tags choisis n\'existe plus.',
            'listes.*.exists' => 'Une des listes choisies n\'existe plus.',
            'custom_fields.max' => '30 champs personnalisés maximum.',
            'custom_fields.*.max' => 'Un champ personnalisé ne peut pas dépasser 500 caractères.',
        ];
    }
}
