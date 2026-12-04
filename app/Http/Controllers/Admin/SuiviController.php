<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\Categorie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Petites actions de suivi (sans paiement) :
 *  - Soutien scolaire / Activités : « Marquer comme contacté » sur une inscription
 *  - Avis : publier / masquer
 *  - Activités : feuille de présence d'une séance
 */
class SuiviController extends Controller
{
    public function contacte(int $id): RedirectResponse
    {
        abort_unless(DB::table('inscriptions')->where('id', $id)->update(['date_contact' => now(), 'updated_at' => now()]), 404);

        return back()->with('succes', 'Inscription marquée comme contactée.');
    }

    public function publicationAvis(int $id, int $etat): RedirectResponse
    {
        abort_unless(DB::table('pro_avis')->where('id', $id)->exists(), 404);
        DB::table('pro_avis')->where('id', $id)->update(['publie' => (bool) $etat, 'updated_at' => now()]);

        return back()->with('succes', $etat ? 'Avis publié sur le site.' : 'Avis masqué : il n’apparaît plus sur le site.');
    }

    /** Feuille de présence : une activité + une date de séance -> liste des inscrits à cocher. */
    public function presences(Request $request): View
    {
        $activites = tap(DB::table('inscriptions'), fn ($q) => Categorie::sqlInscriptions($q, Categorie::ACTIVITES))
            ->whereNotNull('activite')->distinct()->orderBy('activite')->pluck('activite')->all();
        $activite = in_array($request->query('activite'), $activites, true) ? $request->query('activite') : null;
        $date = rescue(fn () => \Illuminate\Support\Carbon::parse((string) $request->query('date', today()->toDateString()))->toDateString(), today()->toDateString(), false);

        $inscrits = $activite
            ? DB::table('inscriptions')->where('activite', $activite)->orderBy('nom_enfant')->get(['id', 'nom_enfant', 'age_enfant', 'nom_parent', 'telephone'])
            : collect();
        $presences = $inscrits->isEmpty() ? collect()
            : DB::table('activite_presences')->whereIn('inscription_id', $inscrits->pluck('id'))->where('date_seance', $date)->get()->keyBy('inscription_id');
        $dernieres = DB::table('activite_presences')->join('inscriptions', 'inscriptions.id', '=', 'activite_presences.inscription_id')
            ->select('inscriptions.activite', 'activite_presences.date_seance', DB::raw('SUM(present) as presents'), DB::raw('COUNT(*) as total'))
            ->groupBy('inscriptions.activite', 'activite_presences.date_seance')->orderByDesc('activite_presences.date_seance')->limit(15)->get();

        return view('admin.activites.presences', compact('activites', 'activite', 'date', 'inscrits', 'presences', 'dernieres'));
    }

    public function enregistrerPresences(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'activite' => 'required|string|max:255',
            'date' => 'required|date',
            'present' => 'nullable|array',
            'remarque' => 'nullable|array',
            'remarque.*' => 'nullable|string|max:500',
        ]);
        $ids = DB::table('inscriptions')->where('activite', $v['activite'])->pluck('id');
        abort_if($ids->isEmpty(), 404);

        DB::transaction(function () use ($ids, $v) {
            foreach ($ids as $id) {
                DB::table('activite_presences')->updateOrInsert(
                    ['inscription_id' => $id, 'date_seance' => $v['date']],
                    ['present' => ! empty($v['present'][$id]), 'remarque' => $v['remarque'][$id] ?? null, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });

        return redirect()->route('admin.activites.presences', ['activite' => $v['activite'], 'date' => $v['date']])
            ->with('succes', 'Présences du ' . \Illuminate\Support\Carbon::parse($v['date'])->format('d/m/Y') . ' enregistrées.');
    }
}
