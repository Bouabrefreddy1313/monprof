<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\CommandeService;
use App\Services\Admin\Commandes\Statut;
use App\Support\Entreprises\VisiteStats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * « Statistiques / Visites » : chiffres clés, chiffre d'affaires par mois et visites du site entreprises.
 * Reprend les statistiques du dashboard entreprises (VisiteStats) et la facturation du dashboard particuliers.
 */
class StatistiquesController extends Controller
{
    public function __invoke(CommandeService $commandes): View
    {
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
            'parSection' => $toutes->groupBy('section')->map(fn ($l) => ['nombre' => $l->count(), 'valide' => $l->where('statut', Statut::VALIDE)->sum('montant')]),
            'parCategorie' => $toutes->where('section', 'particuliers')->groupBy('categorie_libelle')->map->count()->sortDesc(),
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
            'visites' => Schema::hasTable('pro_visites') ? VisiteStats::pourDashboard() : null,
        ]);
    }
}
