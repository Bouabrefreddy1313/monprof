<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Les chiffres seront branchés sur les tables mkt_* au fil des étapes suivantes.
        $chiffres = [
            ['libelle' => 'Contacts', 'valeur' => 0, 'icone' => 'personnes', 'couleur' => 'orange', 'aide' => 'Contacts abonnés'],
            ['libelle' => 'Campagnes envoyées', 'valeur' => 0, 'icone' => 'avion', 'couleur' => 'bleu', 'aide' => 'Depuis le début'],
            ['libelle' => 'Séquences actives', 'valeur' => 0, 'icone' => 'eclair', 'couleur' => 'violet', 'aide' => 'En cours d\'envoi'],
            ['libelle' => 'Tunnels publiés', 'valeur' => 0, 'icone' => 'entonnoir', 'couleur' => 'vert', 'aide' => 'Pages en ligne'],
        ];

        $performances = [
            ['libelle' => 'E-mails envoyés', 'valeur' => '0', 'periode' => '30 derniers jours'],
            ['libelle' => 'Taux d\'ouverture', 'valeur' => '0 %', 'periode' => '30 derniers jours'],
            ['libelle' => 'Taux de clic', 'valeur' => '0 %', 'periode' => '30 derniers jours'],
            ['libelle' => 'Nouveaux contacts', 'valeur' => '0', 'periode' => '30 derniers jours'],
        ];

        $etapes = [
            ['titre' => 'Importez vos contacts', 'texte' => 'Ajoutez vos abonnés depuis un fichier CSV ou un formulaire.', 'icone' => 'personnes'],
            ['titre' => 'Organisez-les avec des tags', 'texte' => 'Classez vos contacts par intérêt, source ou niveau.', 'icone' => 'etiquette'],
            ['titre' => 'Créez votre première campagne', 'texte' => 'Rédigez un e-mail et envoyez-le par petits lots.', 'icone' => 'avion'],
            ['titre' => 'Construisez un tunnel', 'texte' => 'Page de capture, page de vente et page de remerciement.', 'icone' => 'entonnoir'],
        ];

        return view('marketing.dashboard', compact('chiffres', 'performances', 'etapes'));
    }
}
