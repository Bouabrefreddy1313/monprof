<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\OrdreEtapesRequest;
use App\Http\Requests\Marketing\SequenceRequest;
use App\Models\Marketing\EmailSend;
use App\Models\Marketing\Liste;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\SequenceStep;
use App\Models\Marketing\SequenceSubscription;
use App\Models\Marketing\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Séquences automatiques : liste, éditeur (timeline des étapes), statistiques.
 */
class SequenceController extends Controller
{
    public function index(): View
    {
        $sequences = Sequence::query()
            ->withCount([
                'etapes',
                'inscriptions as inscrits_actifs' => fn ($q) => $q->where('statut', 'active'),
                'inscriptions as inscrits_total',
            ])
            ->orderByDesc('actif')
            ->orderBy('nom')
            ->paginate(20);

        return view('marketing.sequences.index', compact('sequences'));
    }

    public function create(): View
    {
        return view('marketing.sequences.create', [
            'sequence' => new Sequence(['declencheur' => 'tag_ajoute']),
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
        ]);
    }

    public function store(SequenceRequest $request): RedirectResponse
    {
        $sequence = Sequence::create($request->donnees());

        return redirect()->route('marketing.sequences.show', $sequence)
            ->with('succes', 'Séquence créée : ajoutez maintenant ses e-mails, puis activez-la.');
    }

    /** Éditeur de la séquence : timeline des étapes. */
    public function show(Sequence $sequence): View
    {
        $etapes = $sequence->etapes()
            ->withCount([
                'envois as nb_envoyes' => fn ($q) => $q->where('statut', 'envoye'),
                'envois as nb_ouverts' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('ouvert_le'),
            ])
            ->get();

        return view('marketing.sequences.show', [
            'sequence' => $sequence,
            'etapes' => $etapes,
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
            'inscritsActifs' => $sequence->inscriptions()->where('statut', 'active')->count(),
        ]);
    }

    public function update(SequenceRequest $request, Sequence $sequence): RedirectResponse
    {
        $sequence->update($request->donnees());

        return back()->with('succes', 'Paramètres de la séquence enregistrés.');
    }

    public function destroy(Sequence $sequence): RedirectResponse
    {
        // Les e-mails encore en file seront annulés à leur passage (inscription supprimée).
        $sequence->delete();

        return redirect()->route('marketing.sequences.index')->with('succes', 'Séquence « ' . $sequence->nom . ' » supprimée.');
    }

    public function activer(Sequence $sequence): RedirectResponse
    {
        if (! $sequence->etapes()->exists()) {
            return back()->with('erreur', 'Ajoutez au moins un e-mail avant d\'activer la séquence.');
        }
        $sequence->forceFill(['actif' => true])->save();

        return back()->with('succes', 'Séquence activée : les nouveaux contacts déclencheurs y seront inscrits automatiquement.');
    }

    public function desactiver(Sequence $sequence): RedirectResponse
    {
        $sequence->forceFill(['actif' => false])->save();

        return back()->with('succes', 'Séquence désactivée : plus aucune inscription ni aucun envoi jusqu\'à la réactivation. Les inscrits reprendront là où ils en étaient.');
    }

    /** Nouvel ordre des étapes (glisser-déposer). */
    public function ordre(OrdreEtapesRequest $request, Sequence $sequence): JsonResponse
    {
        DB::transaction(function () use ($request, $sequence) {
            foreach ($request->validated('ordre') as $position => $id) {
                SequenceStep::where('sequence_id', $sequence->id)->whereKey($id)->update(['ordre' => $position + 1]);
            }
        });

        return response()->json(['message' => 'Ordre des e-mails enregistré.']);
    }

    public function statistiques(Request $request, Sequence $sequence): View
    {
        $inscriptions = $sequence->inscriptions();
        $compteurs = (clone $inscriptions)->select('statut', DB::raw('COUNT(*) as n'))->groupBy('statut')->pluck('n', 'statut');

        $etapes = $sequence->etapes()
            ->withCount([
                'envois as nb_envoyes' => fn ($q) => $q->where('statut', 'envoye'),
                'envois as nb_ouverts' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('ouvert_le'),
                'envois as nb_cliques' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('clique_le'),
                'envois as nb_echecs' => fn ($q) => $q->where('statut', 'echec'),
                'envois as nb_en_attente' => fn ($q) => $q->where('statut', 'en_attente'),
            ])
            ->get();

        $statut = array_key_exists($request->query('statut', ''), SequenceSubscription::STATUTS) ? $request->query('statut') : null;
        $liste = $sequence->inscriptions()->with('contact')
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->latest('demarree_le')
            ->paginate(25)
            ->withQueryString();

        $envoyes = EmailSend::whereIn('sequence_step_id', $etapes->pluck('id'))->where('statut', 'envoye');

        return view('marketing.sequences.statistiques', [
            'sequence' => $sequence,
            'etapes' => $etapes,
            'compteurs' => $compteurs,
            'inscriptions' => $liste,
            'statut' => $statut,
            'totalEnvoyes' => (clone $envoyes)->count(),
            'totalOuverts' => (clone $envoyes)->whereNotNull('ouvert_le')->count(),
            'totalCliques' => (clone $envoyes)->whereNotNull('clique_le')->count(),
        ]);
    }

    public function arreterInscription(Sequence $sequence, SequenceSubscription $inscription): RedirectResponse
    {
        $inscription->arreter();

        return back()->with('succes', 'Inscription arrêtée : ' . ($inscription->contact?->email ?? 'ce contact') . ' ne recevra plus les e-mails de cette séquence.');
    }
}
