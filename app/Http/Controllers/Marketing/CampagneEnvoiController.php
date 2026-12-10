<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\CampagneLancementRequest;
use App\Http\Requests\Marketing\CampagneTagRequest;
use App\Mail\Marketing\CampagneMail;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\Contact;
use App\Models\Marketing\EmailClick;
use App\Models\Marketing\EmailSend;
use App\Models\Marketing\Tag;
use App\Services\Marketing\Ciblage;
use App\Services\Marketing\EnvoiCampagnes;
use App\Services\Marketing\EnvoiSequences;
use App\Services\Marketing\EnvoiTest;
use App\Services\Marketing\Format;
use App\Services\Marketing\Parametres;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Envoi d'une campagne (test, lancement, pause) et page de résultats.
 */
class CampagneEnvoiController extends Controller
{
    /** « Envoyer un test à mon adresse » (immédiat, sans suivi, objet préfixé [TEST]). */
    public function test(Campagne $campagne): RedirectResponse
    {
        $utilisateur = auth('marketing')->user();
        $prenom = explode(' ', trim($utilisateur->nom))[0] ?? '';
        $exemple = new Contact(['prenom' => $prenom, 'nom' => '', 'entreprise' => '', 'email' => $utilisateur->email]);

        [$succes, $message] = EnvoiTest::envoyer($utilisateur->email, new CampagneMail($campagne, $exemple, test: true));

        return back()->with($succes ? 'succes' : 'erreur', $message);
    }

    public function lancer(CampagneLancementRequest $request, Campagne $campagne): RedirectResponse
    {
        if (! $campagne->estModifiable()) {
            return redirect()->route('marketing.campagnes.show', $campagne);
        }
        foreach ([1, 2, 3] as $etape) {
            if (! $campagne->etapeCompletee($etape)) {
                return redirect()->route(Campagne::ETAPES[$etape]['route'], $campagne)
                    ->with('erreur', 'Complétez l\'étape « ' . Campagne::ETAPES[$etape]['libelle'] . ' » avant l\'envoi.');
            }
        }

        $nombre = Ciblage::compter($campagne->ciblage ?? []);
        if ($nombre === 0) {
            return back()->with('erreur', 'Aucun contact abonné ne correspond au ciblage : modifiez-le avant l\'envoi.');
        }

        $campagne->ciblage = array_merge($campagne->ciblage ?? [], ['limiter' => $request->validated('depassement') === 'limiter']);

        if ($request->validated('quand') === 'programmer') {
            $campagne->forceFill(['statut' => 'programmee', 'programmee_le' => Carbon::parse($request->validated('programmee_le'))])->save();

            return redirect()->route('marketing.campagnes.show', $campagne)
                ->with('succes', 'Campagne programmée le ' . $campagne->programmee_le->format('d/m/Y à H:i') . '.');
        }

        $campagne->forceFill(['programmee_le' => null])->save();
        $total = EnvoiCampagnes::demarrer($campagne);

        return redirect()->route('marketing.campagnes.show', $campagne)
            ->with('succes', 'Envoi lancé pour ' . $total . ' destinataire' . ($total > 1 ? 's' : '') . '. Les e-mails partent un par un, en arrière-plan.');
    }

    public function annulerProgrammation(Campagne $campagne): RedirectResponse
    {
        if ($campagne->statut === 'programmee') {
            $campagne->forceFill(['statut' => 'brouillon', 'programmee_le' => null])->save();
        }

        return redirect()->route('marketing.campagnes.envoi', $campagne)->with('succes', 'Programmation annulée : la campagne est de nouveau un brouillon.');
    }

    public function pause(Campagne $campagne): RedirectResponse
    {
        if ($campagne->statut === 'en_cours') {
            $campagne->forceFill(['statut' => 'en_pause'])->save();
        }

        return back()->with('succes', 'Campagne mise en pause : plus aucun e-mail ne part jusqu\'à la reprise.');
    }

    public function reprendre(Campagne $campagne): RedirectResponse
    {
        if ($campagne->statut === 'en_pause') {
            $campagne->forceFill(['statut' => 'en_cours'])->save();
            EnvoiCampagnes::planifierLot($campagne);
        }

        return back()->with('succes', 'Campagne reprise : les envois continuent.');
    }

    /** Page de résultats. */
    public function show(Request $request, Campagne $campagne): View|RedirectResponse
    {
        if ($campagne->statut === 'brouillon') {
            return redirect()->route('marketing.campagnes.parametres', $campagne);
        }

        $envois = $campagne->envois();
        $stats = [
            'destinataires' => $campagne->total_destinataires,
            'envoyes' => (clone $envois)->where('statut', 'envoye')->count(),
            'en_attente' => (clone $envois)->where('statut', 'en_attente')->count(),
            'echecs' => (clone $envois)->where('statut', 'echec')->count(),
            'annules' => (clone $envois)->where('statut', 'annule')->count(),
            'ouverts' => (clone $envois)->whereNotNull('ouvert_le')->count(),
            'cliques' => (clone $envois)->whereNotNull('clique_le')->count(),
            'desinscriptions' => (clone $envois)->where('statut', 'envoye')
                ->whereHas('contact', fn ($q) => $q->where('statut', 'desabonne')->whereColumn('mkt_contacts.desabonne_at', '>=', 'mkt_email_sends.envoye_le'))
                ->count(),
        ];
        $stats['taux_ouverture'] = Format::pourcent($stats['ouverts'], $stats['envoyes']);
        $stats['taux_clic'] = Format::pourcent($stats['cliques'], $stats['envoyes']);

        $filtre = $request->query('filtre');
        $destinataires = $campagne->envois()->with('contact')
            ->when($filtre === 'ouverts', fn ($q) => $q->whereNotNull('ouvert_le'))
            ->when($filtre === 'cliques', fn ($q) => $q->whereNotNull('clique_le'))
            ->when(array_key_exists($filtre ?? '', EmailSend::STATUTS), fn ($q) => $q->where('statut', $filtre))
            ->orderByRaw('envoye_le IS NULL, envoye_le DESC')->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $liens = EmailClick::query()
            ->whereIn('email_send_id', $campagne->envois()->select('id'))
            ->select('url', DB::raw('COUNT(*) as clics'), DB::raw('COUNT(DISTINCT email_send_id) as personnes'))
            ->groupBy('url')
            ->orderByDesc('clics')
            ->limit(10)
            ->get();

        return view('marketing.campagnes.show', [
            'campagne' => $campagne,
            'stats' => $stats,
            'destinataires' => $destinataires,
            'filtre' => $filtre,
            'liens' => $liens,
            'tags' => Tag::orderBy('nom')->get(),
            'parCampagne' => Parametres::get('emails_per_campaign'),
            'prochainLot' => $campagne->envois()->where('statut', 'en_attente')->min('programme_pour'),
        ]);
    }

    /** Ajoute un tag aux destinataires qui ont ouvert ou cliqué. */
    public function taguer(CampagneTagRequest $request, Campagne $campagne): RedirectResponse
    {
        $colonne = $request->validated('segment') === 'cliques' ? 'clique_le' : 'ouvert_le';
        $ids = $campagne->envois()->whereNotNull($colonne)->pluck('contact_id');
        $tag = Tag::findOrFail($request->validated('tag_id'));
        EnvoiSequences::tagsAjoutes($tag->contacts()->syncWithoutDetaching($ids)['attached'], [$tag->id]);

        return back()->with('succes', 'Tag « ' . $tag->nom . ' » ajouté à ' . $ids->count() . ' contact' . ($ids->count() > 1 ? 's' : '') . '.');
    }
}
