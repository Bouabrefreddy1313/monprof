<?php

namespace App\Mail\Marketing;

use App\Models\Marketing\Campagne;
use App\Models\Marketing\Contact;

/**
 * E-mail d'une campagne, personnalisé pour un contact.
 * Un bouton « Découvrir notre site » est ajouté sous le contenu (config marketing.bouton_site) ;
 * il est ajouté avant la préparation du contenu, donc son clic est suivi comme les autres liens.
 */
class CampagneMail extends EmailContenu
{
    public function __construct(Campagne $campagne, Contact $contact, ?int $envoiId = null, bool $test = false)
    {
        parent::__construct($campagne->objet ?: $campagne->nom, $campagne->preheader, self::avecBoutonSite($campagne->contenu_html), $contact, $envoiId, $test);
    }

    private static function avecBoutonSite(?string $html): ?string
    {
        $url = (string) config('marketing.bouton_site.url');
        if (! preg_match('#^https?://#i', $url)) {
            return $html;
        }

        $bouton = '<p style="margin:28px 0 8px; text-align:center;">'
            . '<a href="' . e($url) . '" style="display:inline-block;background:#FF6B35;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:13px 28px;border-radius:8px;">'
            . e(config('marketing.bouton_site.libelle', 'Découvrir notre site')) . '</a></p>';

        return $html . $bouton;
    }
}
