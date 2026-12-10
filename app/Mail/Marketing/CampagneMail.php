<?php

namespace App\Mail\Marketing;

use App\Models\Marketing\Campagne;
use App\Models\Marketing\Contact;

/**
 * E-mail d'une campagne, personnalisé pour un contact.
 */
class CampagneMail extends EmailContenu
{
    public function __construct(Campagne $campagne, Contact $contact, ?int $envoiId = null, bool $test = false)
    {
        parent::__construct($campagne->objet ?: $campagne->nom, $campagne->preheader, $campagne->contenu_html, $contact, $envoiId, $test);
    }
}
