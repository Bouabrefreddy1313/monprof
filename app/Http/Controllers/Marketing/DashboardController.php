<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Envoi;
use App\Models\Marketing\Tag;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $abonnes = Contact::envoyables()->count();
        $nouveaux = Contact::where('created_at', '>=', now()->subDays(30))->count();
        $envoyes30j = Envoi::reussis()->whereIn('type', ['campagne', 'sequence'])->where('envoye_at', '>=', now()->subDays(30))->count();

        // Campagnes, séquences et tunnels : branchés aux étapes suivantes.
        $chiffres = [
            ['libelle' => 'Contacts', 'valeur' => $abonnes, 'icone' => 'personnes', 'couleur' => 'orange', 'aide' => 'Contacts abonnés', 'route' => 'marketing.contacts.index'],
            ['libelle' => 'Campagnes envoyées', 'valeur' => 0, 'icone' => 'avion', 'couleur' => 'bleu', 'aide' => 'Depuis le début', 'route' => null],
            ['libelle' => 'Séquences actives', 'valeur' => 0, 'icone' => 'eclair', 'couleur' => 'violet', 'aide' => 'En cours d\'envoi', 'route' => null],
            ['libelle' => 'Tunnels publiés', 'valeur' => 0, 'icone' => 'entonnoir', 'couleur' => 'vert', 'aide' => 'Pages en ligne', 'route' => null],
        ];

        $performances = [
            ['libelle' => 'E-mails envoyés', 'valeur' => number_format($envoyes30j, 0, ',', ' '), 'periode' => '30 derniers jours'],
            ['libelle' => 'Taux d\'ouverture', 'valeur' => '0 %', 'periode' => '30 derniers jours'],
            ['libelle' => 'Taux de clic', 'valeur' => '0 %', 'periode' => '30 derniers jours'],
            ['libelle' => 'Nouveaux contacts', 'valeur' => number_format($nouveaux, 0, ',', ' '), 'periode' => '30 derniers jours'],
        ];

        $etapes = [
            ['titre' => 'Importez vos contacts', 'texte' => 'Ajoutez vos abonnés depuis un fichier CSV ou Excel.', 'icone' => 'personnes', 'fait' => Contact::exists(), 'route' => 'marketing.imports.index'],
            ['titre' => 'Organisez-les avec des tags', 'texte' => 'Classez vos contacts par intérêt, source ou niveau.', 'icone' => 'etiquette', 'fait' => Tag::exists(), 'route' => 'marketing.tags.index'],
            ['titre' => 'Créez votre première campagne', 'texte' => 'Rédigez un e-mail et envoyez-le par petits lots.', 'icone' => 'avion', 'fait' => false, 'route' => null],
            ['titre' => 'Construisez un tunnel', 'texte' => 'Page de capture, page de vente et page de remerciement.', 'icone' => 'entonnoir', 'fait' => false, 'route' => null],
        ];

        return view('marketing.dashboard', compact('chiffres', 'performances', 'etapes'));
    }
}
