<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\CommandeService;
use App\Services\Admin\Commandes\Statut;
use App\Services\Admin\Equipe;
use App\Services\Admin\Leads\LeadService;
use App\Support\Entreprises\VisiteStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Page d'accueil du dashboard (après connexion). Le contenu dépend du rôle :
 *  - commercial : commandes en attente, leads à relancer, bons vendus ce mois, 5 dernières commandes, 5 leads urgents
 *  - admin      : la même chose + revenus, nouvelles inscriptions, avis récents, visites, évolution des revenus
 */
class TableauDeBordController extends Controller
{
    public function __invoke(Request $request, CommandeService $commandes, LeadService $leads): View
    {
        /** @var Equipe $equipe */
        $equipe = $request->attributes->get('equipe');
        $debutMois = now()->startOfMonth();

        $toutes = $commandes->toutes();
        $attente = $toutes->where('statut', Statut::ATTENTE);
        $tousLeads = $leads->tous();
        $aRelancer = $tousLeads->where('statut', 'nouveau');

        $donnees = [
            'attente' => ['nombre' => $attente->count(), 'montant' => $attente->sum('montant')],
            'leadsARelancer' => collect(LeadService::CANAUX)->map(fn ($libelle, $canal) => [
                'libelle' => $libelle, 'nombre' => $aRelancer->where('canal', $canal)->count(),
            ])->all(),
            'bonsDuMois' => $toutes->whereIn('categorie', [Categorie::BONS, Categorie::BONS_ENTREPRISE])
                ->filter(fn ($l) => $l['date'] && $l['date']->gte($debutMois))->count(),
            'dernieresCommandes' => $toutes->sortByDesc(fn ($l) => $l['date']?->timestamp ?? 0)->take(5)->values(),
            // Les plus urgents : à relancer depuis le plus longtemps
            'leadsUrgents' => $aRelancer->sortBy(fn ($l) => $l['date']?->timestamp ?? PHP_INT_MAX)->take(5)->values(),
            'admin' => null,
        ];

        if ($equipe->estAdmin()) {
            $valides = $toutes->where('statut', Statut::VALIDE);
            $inscriptionsDuMois = fn (array $categories) => Schema::hasTable('inscriptions')
                ? DB::table('inscriptions')->where('created_at', '>=', $debutMois)
                    ->where(fn ($q) => collect($categories)->each(fn ($c) => $q->orWhere(fn ($o) => Categorie::sqlInscriptions($o, $c))))->count()
                : 0;

            $donnees['admin'] = [
                'revenusMois' => $valides->filter(fn ($l) => $l['date'] && $l['date']->gte($debutMois))->sum('montant'),
                'revenusTotal' => $valides->sum('montant'),
                'inscriptions' => [
                    ['Soutien scolaire', $inscriptionsDuMois([Categorie::SOUTIEN, Categorie::BILINGUES]), route('admin.ressources.index', 'inscriptions-soutien')],
                    ['Formations (réservations)', Schema::hasTable('reservations') ? DB::table('reservations')->where('created_at', '>=', $debutMois)->count() : 0, route('admin.ressources.index', 'reservations')],
                    ['Activités extrascolaires', $inscriptionsDuMois([Categorie::ACTIVITES]), route('admin.ressources.index', 'inscriptions-activites')],
                ],
                'avisRecents' => Schema::hasTable('pro_avis') ? DB::table('pro_avis')->where('created_at', '>=', now()->subDays(30))->count() : 0,
                'visites' => Schema::hasTable('pro_visites') ? rescue(fn () => VisiteStats::pourDashboard(null)['resume']['mois'], null, false) : null,
                'revenusParMois' => collect(range(5, 0))->map(function ($i) use ($valides) {
                    $mois = now()->startOfMonth()->subMonths($i);

                    return [
                        'libelle' => ucfirst($mois->translatedFormat('M')),
                        'montant' => $valides->filter(fn ($l) => $l['date'] && $l['date']->format('Y-m') === $mois->format('Y-m'))->sum('montant'),
                    ];
                })->all(),
            ];
        }

        return view('admin.tableau-de-bord', $donnees);
    }
}
