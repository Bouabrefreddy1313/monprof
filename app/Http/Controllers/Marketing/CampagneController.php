<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\CampagneCiblageRequest;
use App\Http\Requests\Marketing\CampagneContenuRequest;
use App\Http\Requests\Marketing\CampagneParametresRequest;
use App\Mail\Marketing\CampagneMail;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Liste;
use App\Models\Marketing\Tag;
use App\Services\Marketing\Ciblage;
use App\Services\Marketing\ContenuEmail;
use App\Services\Marketing\EnvoiCampagnes;
use App\Services\Marketing\Parametres;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Liste des campagnes et formulaire de création en 5 étapes.
 */
class CampagneController extends Controller
{
    public function index(Request $request): View
    {
        $statut = array_key_exists($request->query('statut', ''), Campagne::STATUTS) ? $request->query('statut') : null;

        $campagnes = Campagne::query()
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->when($request->query('q'), fn ($q, $terme) => $q->where(fn ($q) => $q->where('nom', 'like', "%{$terme}%")->orWhere('objet', 'like', "%{$terme}%")))
            ->withCount([
                'envois as nb_envoyes' => fn ($q) => $q->where('statut', 'envoye'),
                'envois as nb_ouverts' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('ouvert_le'),
                'envois as nb_cliques' => fn ($q) => $q->where('statut', 'envoye')->whereNotNull('clique_le'),
            ])
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('marketing.campagnes.index', ['campagnes' => $campagnes, 'statut' => $statut]);
    }

    // ================= Étape 1 : paramètres

    public function create(): View
    {
        return view('marketing.campagnes.parametres', ['campagne' => new Campagne()]);
    }

    public function store(CampagneParametresRequest $request): RedirectResponse
    {
        $campagne = Campagne::create(array_merge($request->validated(), ['user_id' => auth('marketing')->id()]));

        return redirect()->route('marketing.campagnes.contenu', $campagne);
    }

    public function parametres(Campagne $campagne): View|RedirectResponse
    {
        return $this->siModifiable($campagne) ?? view('marketing.campagnes.parametres', compact('campagne'));
    }

    public function majParametres(CampagneParametresRequest $request, Campagne $campagne): RedirectResponse
    {
        if ($redirection = $this->siModifiable($campagne)) {
            return $redirection;
        }
        $campagne->update($request->validated());

        return $this->suite($request, $campagne, 'marketing.campagnes.contenu');
    }

    // ================= Étape 2 : contenu

    public function contenu(Campagne $campagne): View|RedirectResponse
    {
        return $this->siModifiable($campagne) ?? view('marketing.campagnes.contenu', [
            'campagne' => $campagne,
            'variables' => ContenuEmail::VARIABLES,
        ]);
    }

    public function majContenu(CampagneContenuRequest $request, Campagne $campagne): RedirectResponse
    {
        if ($redirection = $this->siModifiable($campagne)) {
            return $redirection;
        }
        $html = $request->validated('contenu_html');
        $campagne->update(['contenu_html' => $html, 'contenu_texte' => ContenuEmail::texte($html)]);

        return $this->suite($request, $campagne, 'marketing.campagnes.ciblage');
    }

    // ================= Étape 3 : ciblage

    public function ciblage(Campagne $campagne): View|RedirectResponse
    {
        return $this->siModifiable($campagne) ?? view('marketing.campagnes.ciblage', [
            'campagne' => $campagne,
            'tags' => Tag::withCount(['contacts' => fn ($q) => $q->envoyables()])->orderBy('nom')->get(),
            'listes' => Liste::withCount(['contacts' => fn ($q) => $q->envoyables()])->orderBy('nom')->get(),
            'abonnes' => Contact::envoyables()->count(),
            'nombre' => Ciblage::compter($campagne->ciblage ?? []),
        ]);
    }

    public function majCiblage(CampagneCiblageRequest $request, Campagne $campagne): RedirectResponse
    {
        if ($redirection = $this->siModifiable($campagne)) {
            return $redirection;
        }
        $campagne->update(['ciblage' => array_merge($campagne->ciblage ?? [], $request->ciblage())]);

        return $this->suite($request, $campagne, 'marketing.campagnes.apercu');
    }

    /** Nombre de contacts abonnés ciblés (compteur en direct de l'étape 3). */
    public function compter(Request $request): JsonResponse
    {
        $ids = fn (string $cle) => array_filter(array_map('intval', (array) $request->query($cle, [])));
        $nombre = Ciblage::compter([
            'tous' => $request->boolean('tous'),
            'tags' => $ids('tags'),
            'listes' => $ids('listes'),
            'exclure_tags' => $ids('exclure_tags'),
            'exclure_listes' => $ids('exclure_listes'),
        ]);

        return response()->json([
            'nombre' => $nombre,
            'jours' => EnvoiCampagnes::joursNecessaires($nombre),
            'par_campagne' => Parametres::get('emails_per_campaign'),
        ]);
    }

    // ================= Étape 4 : aperçu

    public function apercu(Campagne $campagne): View|RedirectResponse
    {
        if ($redirection = $this->siModifiable($campagne)) {
            return $redirection;
        }

        $exemple = $this->contactExemple($campagne);

        return view('marketing.campagnes.apercu', [
            'campagne' => $campagne,
            'exemple' => $exemple,
            'objet' => ContenuEmail::personnaliser($campagne->objet, $exemple),
            'preheader' => ContenuEmail::personnaliser($campagne->preheader, $exemple),
            'texte' => ContenuEmail::texte(ContenuEmail::personnaliser($campagne->contenu_html, $exemple, html: true)),
        ]);
    }

    /** HTML complet de l'e-mail pour l'iframe d'aperçu (sans suivi). */
    public function rendu(Campagne $campagne): Response
    {
        $html = (new CampagneMail($campagne, $this->contactExemple($campagne)))->render();

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    // ================= Étape 5 : envoi

    public function envoi(Campagne $campagne): View|RedirectResponse
    {
        if ($redirection = $this->siModifiable($campagne)) {
            return $redirection;
        }

        $nombre = Ciblage::compter($campagne->ciblage ?? []);

        return view('marketing.campagnes.envoi', [
            'campagne' => $campagne,
            'nombre' => $nombre,
            'parCampagne' => Parametres::get('emails_per_campaign'),
            'plafond' => Parametres::get('daily_limit'),
            'delai' => Parametres::get('delay_seconds'),
            'jours' => EnvoiCampagnes::joursNecessaires($nombre),
            'duree' => EnvoiCampagnes::dureeEstimee($nombre),
            'plage' => ['debut' => \App\Services\Marketing\PlageEnvoi::debut(), 'fin' => \App\Services\Marketing\PlageEnvoi::fin(),
                'jours' => \App\Services\Marketing\PlageEnvoi::jours(), 'libelle' => \App\Services\Marketing\PlageEnvoi::libelle()],
            'maintenantLocal' => \App\Services\Marketing\Fuseau::maintenant()->format('Y-m-d\TH:i'),
            'maxLocal' => \App\Services\Marketing\Fuseau::maintenant()->addMonthsNoOverflow(6)->format('Y-m-d\TH:i'),
            'etapesManquantes' => collect([1, 2, 3])->reject(fn ($e) => $campagne->etapeCompletee($e))->all(),
        ]);
    }

    // ================= Actions

    public function dupliquer(Campagne $campagne): RedirectResponse
    {
        $copie = $campagne->replicate(['statut', 'programmee_le', 'envoyee_le', 'terminee_le', 'total_destinataires']);
        $copie->nom = mb_substr($campagne->nom . ' (copie)', 0, 255);
        $copie->user_id = auth('marketing')->id();
        $copie->statut = 'brouillon';
        $copie->save();

        return redirect()->route('marketing.campagnes.parametres', $copie)->with('succes', 'Campagne dupliquée : vous pouvez la modifier.');
    }

    public function destroy(Campagne $campagne): RedirectResponse
    {
        if ($campagne->statut !== 'brouillon') {
            return back()->with('erreur', 'Seules les campagnes en brouillon peuvent être supprimées.');
        }
        $campagne->delete();

        return redirect()->route('marketing.campagnes.index')->with('succes', 'Campagne « ' . $campagne->nom . ' » supprimée.');
    }

    // ================= Outils

    /** Une campagne déjà partie n'est plus modifiable : on affiche ses résultats. */
    private function siModifiable(Campagne $campagne): ?RedirectResponse
    {
        return $campagne->estModifiable()
            ? null
            : redirect()->route('marketing.campagnes.show', $campagne)->with('info', 'Cette campagne est déjà partie : elle n\'est plus modifiable.');
    }

    /** « Enregistrer » reste sur l'étape, « Continuer » passe à la suivante. */
    private function suite(Request $request, Campagne $campagne, string $routeSuivante): RedirectResponse
    {
        if ($request->input('apres') === 'rester') {
            return back()->with('succes', 'Modifications enregistrées.');
        }

        return redirect()->route($routeSuivante, $campagne);
    }

    /** Contact utilisé pour l'aperçu : le premier destinataire, sinon un exemple fictif. */
    private function contactExemple(Campagne $campagne): Contact
    {
        return Ciblage::requete($campagne->ciblage ?? [])->orderBy('id')->first()
            ?? new Contact(['prenom' => 'Aminata', 'nom' => 'Koné', 'entreprise' => 'École Les Lauriers', 'email' => 'exemple@monprofchezmoi-ci.com']);
    }
}
