<?php

namespace App\Mail\Marketing;

use App\Models\Marketing\Contact;
use App\Services\Marketing\ContenuEmail;

/**
 * E-mail marketing rédigé dans l'éditeur (campagne ou étape de séquence), personnalisé pour un contact.
 * Avec $envoiId : liens suivis + pixel d'ouverture. Sans (test, aperçu) : aucun suivi.
 */
class EmailContenu extends MarketingMailable
{
    public string $contenuHtml;

    public string $contenuTexte;

    public ?string $pixel = null;

    public function __construct(string $objet, ?string $preheader, ?string $html, Contact $contact, ?int $envoiId = null, bool $test = false)
    {
        parent::__construct(
            sujet: ($test ? '[TEST] ' : '') . ContenuEmail::personnaliser($objet, $contact),
            preheader: ContenuEmail::personnaliser($preheader, $contact) ?: null,
        );

        $personnalise = ContenuEmail::personnaliser($html, $contact, html: true);
        $this->contenuHtml = ContenuEmail::preparer($personnalise, $envoiId);
        $this->contenuTexte = ContenuEmail::texte($personnalise);
        $this->pixel = $envoiId ? ContenuEmail::urlOuverture($envoiId) : null;

        // Destinataire réel : lien de désinscription personnel (les tests n'en ont pas).
        if (! $test && $contact->exists) {
            $this->pourContact($contact);
        }
    }

    protected function vueHtml(): string
    {
        return 'emails.marketing.campagne';
    }

    protected function vueTexte(): string
    {
        return 'emails.marketing.campagne-texte';
    }

    protected function donnees(): array
    {
        return [
            'contenu' => $this->contenuHtml,
            'texte' => $this->contenuTexte,
            'pixel' => $this->pixel,
        ];
    }
}
