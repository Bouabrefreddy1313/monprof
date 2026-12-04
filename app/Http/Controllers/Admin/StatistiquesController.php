<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\CommandeService;
use App\Services\Admin\Leads\LeadService;
use App\Services\Admin\Commandes\Statut;
use App\Support\Entreprises\VisiteStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * « Statistiques » : chiffres clés, chiffre d'affaires par mois, commandes par onglet, conversion des leads,
 * visites et pages vues (particuliers + entreprises, voir le middleware EnregistrerVisite).
 * Reprend les statistiques du dashboard entreprises (VisiteStats) et la facturation du dashboard particuliers.
 */
class StatistiquesController extends Controller
{
    public function __invoke(Request $request, CommandeService $commandes, LeadService $leads): View
    {
        $espace = in_array($request->query('espace'), ['particuliers', 'entreprises'], true) ? $request->query('espace') : null;

        // Conversion des leads : part des leads « Devenu client », par source et par canal
        $tousLeads = $leads->tous();
        $taux = fn ($lignes) => ['total' => $lignes->count(), 'convertis' => $lignes->where('statut', 'converti')->count(),
            'taux' => $lignes->count() ? round(100 * $lignes->where('statut', 'converti')->count() / $lignes->count(), 1) : 0];
        $conversion = [
            'global' => $taux($tousLeads),
            'sources' => collect(LeadService::SOURCES)->map(fn ($libelle, $cle) => ['libelle' => $libelle] + $taux($tousLeads->where('source', $cle)))->all(),
            'canaux' => collect(LeadService::CANAUX)->map(fn ($libelle, $cle) => ['libelle' => $libelle] + $taux($tousLeads->where('canal', $cle)))->all(),
        ];

        $toutes = $commandes->toutes();

        // Chiffre d'affaires validé et en attente sur les 12 derniers mois
        $mois = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $parMois = $mois->map(function ($debut) use ($toutes) {
            $duMois = $toutes->filter(fn ($l) => $l['date'] && $l['date']->format('Y-m') === $debut->format('Y-m'));

            return [
                'libelle' => ucfirst($debut->translatedFormat('M y')),
                'valide' => $duMois->where('statut', Statut::VALIDE)->sum('montant'),
                'attente' => $duMois->where('statut', Statut::ATTENTE)->sum('montant'),
                'nombre' => $duMois->count(),
            ];
        });

        $compte = fn (string $table, ?\Closure $f = null) => Schema::hasTable($table) ? ($f ? $f(DB::table($table)) : DB::table($table))->count() : 0;

        return view('admin.statistiques', [
            'recap' => $commandes->recapitulatif(),
            'parSection' => collect(CommandeService::SECTIONS)->map(fn ($libelle, $s) => ['libelle' => $libelle, 'nombre' => $toutes->where('section', $s)->count(),
                'attente' => $toutes->where('section', $s)->where('statut', Statut::ATTENTE)->count(),
                'valide' => $toutes->where('section', $s)->where('statut', Statut::VALIDE)->sum('montant')]),
            'parCategorie' => $toutes->groupBy('categorie_libelle')->map->count()->sortDesc(),
            'conversion' => $conversion,
            'espace' => $espace,
            'parMois' => $parMois,
            'chiffres' => [
                ['Formations entreprises', $compte('pro_formations')],
                ['Cours entreprises', $compte('pro_cours')],
                ['Cours particuliers', $compte('cours')],
                ['Comptes particuliers', $compte('users')],
                ['Leads du diagnostic', $compte('leads')],
                ['Abonnés newsletter', $compte('subscribers', fn ($q) => $q->where('is_active', true))],
                ['Avis clients', $compte('pro_avis')],
                ['Téléchargements', $compte('pro_telechargements') + $compte('pro_telechargements_pdf')],
            ],
            'visites' => Schema::hasTable('pro_visites') ? VisiteStats::pourDashboard($espace) : null,
        ]);
    }
}
