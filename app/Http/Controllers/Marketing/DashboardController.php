<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\Contact;
use App\Models\Marketing\EmailSend;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\SoumissionTunnel;
use App\Models\Marketing\Tag;
use App\Models\Marketing\Tunnel;
use App\Models\Marketing\VisiteTunnel;
use App\Services\Marketing\Format;
use App\Services\Marketing\QuotaEnvoi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Tableau de bord du module marketing.
 */
class DashboardController extends Controller
{
    private const JOURS = 30;

    public function index(): View
    {
        $debut = now()->subDays(self::JOURS - 1)->startOfDay();

        // E-mails de campagnes et de séquences envoyés sur 30 jours (base des taux moyens)
        $envoyes = EmailSend::where('statut', 'envoye')->where('envoye_le', '>=', $debut);
        $nbEnvoyes = (clone $envoyes)->count();
        $taux = fn (string $colonne) => Format::pourcent($nbEnvoyes ? (clone $envoyes)->whereNotNull($colonne)->count() : 0, $nbEnvoyes);

        $nouveaux = Contact::where('created_at', '>=', $debut)->count();
        $nouveauxAvant = Contact::whereBetween('created_at', [$debut->copy()->subDays(self::JOURS), $debut])->count();
        $contactsTunnels = SoumissionTunnel::whereNotNull('contact_id')->where('created_at', '>=', $debut)->distinct()->count('contact_id');

        $indicateurs = [
            ['libelle' => 'Contacts abonnés', 'valeur' => $this->nombre(Contact::envoyables()->count()), 'detail' => $this->nombre(Contact::count()) . ' contacts au total', 'icone' => 'personnes', 'couleur' => 'orange', 'route' => 'marketing.contacts.index'],
            ['libelle' => 'Nouveaux contacts', 'valeur' => $this->nombre($nouveaux), 'detail' => $this->evolution($nouveaux, $nouveauxAvant), 'icone' => 'ajout-personne', 'couleur' => 'bleu', 'route' => 'marketing.contacts.index'],
            ['libelle' => 'E-mails envoyés aujourd\'hui', 'valeur' => QuotaEnvoi::envoyesAujourdhui() . ' / ' . QuotaEnvoi::limite(), 'detail' => 'Plafond journalier', 'icone' => 'avion', 'couleur' => 'violet', 'route' => 'marketing.settings.index'],
            ['libelle' => 'Taux d\'ouverture moyen', 'valeur' => $taux('ouvert_le'), 'detail' => $this->nombre($nbEnvoyes) . ' e-mails sur 30 jours', 'icone' => 'oeil', 'couleur' => 'vert', 'route' => 'marketing.campagnes.index'],
            ['libelle' => 'Taux de clic moyen', 'valeur' => $taux('clique_le'), 'detail' => 'Campagnes et séquences', 'icone' => 'cible', 'couleur' => 'orange', 'route' => 'marketing.campagnes.index'],
            ['libelle' => 'Contacts via les tunnels', 'valeur' => $this->nombre($contactsTunnels), 'detail' => '30 derniers jours', 'icone' => 'entonnoir', 'couleur' => 'bleu', 'route' => 'marketing.tunnels.index'],
        ];

        $etapes = [
            ['titre' => 'Importez vos contacts', 'fait' => Contact::exists(), 'route' => 'marketing.imports.index'],
            ['titre' => 'Organisez-les avec des tags', 'fait' => Tag::exists(), 'route' => 'marketing.tags.index'],
            ['titre' => 'Envoyez une première campagne', 'fait' => Campagne::whereIn('statut', ['en_cours', 'en_pause', 'terminee'])->exists(), 'route' => 'marketing.campagnes.create'],
            ['titre' => 'Activez une séquence', 'fait' => Sequence::where('actif', true)->exists(), 'route' => 'marketing.sequences.create'],
            ['titre' => 'Publiez un tunnel', 'fait' => Tunnel::where('statut', 'publie')->exists(), 'route' => 'marketing.tunnels.create'],
        ];

        return view('marketing.dashboard', [
            'indicateurs' => $indicateurs,
            'serie' => $this->nouveauxParJour($debut),
            'campagnes' => $this->dernieresCampagnes(),
            'tunnels' => $this->meilleursTunnels($debut),
            'etapes' => $etapes,
            'prochains' => Campagne::where('statut', 'programmee')->orderBy('programmee_le')->limit(5)->get()
                ->each(fn (Campagne $c) => $c->setAttribute('estimation', \App\Services\Marketing\Ciblage::compter($c->ciblage ?? []))),
            'enRetard' => Campagne::where('statut', 'en_pause')->whereNull('envoyee_le')->whereNotNull('programmee_le')->orderBy('programmee_le')->get(),
        ]);
    }

    /** Nouveaux contacts par jour sur 30 jours (jours sans inscription compris). */
    private function nouveauxParJour(Carbon $debut): Collection
    {
        $parJour = Contact::withTrashed()
            ->where('created_at', '>=', $debut)
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as n')
            ->groupBy('jour')
            ->pluck('n', 'jour');

        return collect(range(0, self::JOURS - 1))->map(function (int $i) use ($debut, $parJour) {
            $jour = $debut->copy()->addDays($i);

            return [
                'date' => $jour->toDateString(),
                'libelle' => $jour->locale('fr')->translatedFormat('j M'),
                'libelle_long' => $jour->locale('fr')->translatedFormat('l j F'),
                'n' => (int) ($parJour[$jour->toDateString()] ?? 0),
            ];
        });
    }

    private function dernieresCampagnes(): Collection
    {
        return Campagne::whereIn('statut', ['programmee', 'en_cours', 'en_pause', 'terminee'])
            ->withCount([
                'envois as nb_envoyes' => fn ($q) => $q->where('statut', 'envoye'),
                'envois as nb_ouverts' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('ouvert_le'),
                'envois as nb_cliques' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('clique_le'),
            ])
            ->orderByRaw('COALESCE(envoyee_le, programmee_le) DESC')
            ->limit(5)
            ->get();
    }

    /** Tunnels publiés classés par contacts obtenus sur 30 jours. */
    private function meilleursTunnels(Carbon $debut): Collection
    {
        return Tunnel::where('statut', 'publie')->get()
            ->map(function (Tunnel $tunnel) use ($debut) {
                $etapes = $tunnel->etapes()->pluck('id');
                $visiteurs = VisiteTunnel::whereIn('funnel_step_id', $etapes)->where('created_at', '>=', $debut)->distinct()->count('session_id');
                $contacts = SoumissionTunnel::whereIn('funnel_step_id', $etapes)->whereNotNull('contact_id')->where('created_at', '>=', $debut)->distinct()->count('contact_id');

                return (object) [
                    'tunnel' => $tunnel,
                    'visiteurs' => $visiteurs,
                    'contacts' => $contacts,
                    'taux' => $visiteurs ? Format::pourcent($contacts, $visiteurs) : null,
                    'largeur' => $visiteurs ? min(100, round($contacts / $visiteurs * 100)) : 0,
                ];
            })
            ->sortByDesc(fn ($t) => [$t->contacts, $t->visiteurs])
            ->take(5)
            ->values();
    }

    private function nombre(int $n): string
    {
        return Format::nombre($n);
    }

    private function evolution(int $actuel, int $avant): string
    {
        if ($avant === 0) {
            return '30 derniers jours';
        }
        $ecart = round(($actuel - $avant) / $avant * 100);

        return ($ecart >= 0 ? '+' : '') . $ecart . ' % vs les 30 jours précédents';
    }
}
