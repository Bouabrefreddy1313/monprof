<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * « Prospection › Leads du diagnostic » dans le dashboard unique.
 *
 * Reprend la logique de DiagnosticLeadController (filtres, changement de statut, notes,
 * assignation, changement de cours recommandé, export CSV, journal des actions).
 * Seules les vues changent ; le choix du cours se fait par recherche (12 000+ cours).
 */
class LeadController extends DiagnosticLeadController
{
    protected string $vueIndex = 'admin.prospection.leads';

    public const STATUTS = [
        'nouveau' => 'Nouveau', 'contacte' => 'Contacté', 'en_discussion' => 'En discussion',
        'converti' => 'Converti', 'perdu' => 'Perdu',
    ];

    public function show($id)
    {
        $lead = Lead::with(['session.answers.question', 'coursRecommande', 'assignee', 'activities.admin'])->findOrFail($id);

        return view('admin.prospection.lead', [
            'lead' => $lead,
            'admins' => Admin::orderBy('name')->get(),
        ]);
    }

    /** Recherche d'un cours (espace particuliers) pour « changer le cours recommandé ». */
    public function rechercherCours(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(DB::table('cours')->where('titre', 'like', "%{$q}%")->orderBy('titre')->limit(20)->get(['id', 'titre']));
    }
}
