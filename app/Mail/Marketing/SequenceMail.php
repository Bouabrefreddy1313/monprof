<?php

namespace App\Mail\Marketing;

use App\Models\Marketing\Contact;
use App\Models\Marketing\SequenceStep;

/**
 * E-mail d'une étape de séquence, personnalisé pour un contact.
 */
class SequenceMail extends EmailContenu
{
    public function __construct(SequenceStep $etape, Contact $contact, ?int $envoiId = null, bool $test = false)
    {
        parent::__construct($etape->objet, $etape->preheader, $etape->contenu_html, $contact, $envoiId, $test);
    }
}
