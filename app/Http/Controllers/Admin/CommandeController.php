<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\CommandeService;
use App\Services\Admin\Commandes\Statut;
use App\Services\Admin\Commandes\Traitement;
use App\Services\Admin\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Page « Commandes » : toutes les commandes des deux espaces, via CommandeService.
 */
class CommandeController extends Controller
{
    public function __construct(private CommandeService $commandes)
    {
    }

    public function index(Request $request): View
    {
        $section = $this->section($request);
        $filtres = $this->filtres($request);

        $lignes = $this->commandes->filtrer($this->commandes->section($section), $filtres);

        return view('admin.commandes.index', [
            'section' => $section,
            'sections' => CommandeService::SECTIONS,
            'compteurs' => $this->commandes->compteurs(),
            'recap' => $this->commandes->recapitulatif(),
            'filtres' => $filtres,
            // Sous-onglets : une catégorie par type de commande, avec son nombre de commandes
            'categories' => Categorie::pour($section),
            'compteursCategories' => $this->commandes->compteursCategories($section),
            'colonnes' => $filtres['categorie'] ? (Categorie::COLONNES[$filtres['categorie']] ?? []) : [],
            'commandes' => $this->commandes->paginer($lignes),
            'totalFiltre' => ['nombre' => $lignes->count(), 'montant' => $lignes->sum('montant')],
        ]);
    }

    public function exporter(Request $request): StreamedResponse
    {
        $section = $this->section($request);
        $filtres = $this->filtres($request);
        $lignes = $this->commandes->filtrer($this->commandes->section($section), $filtres);
        $suffixe = $filtres['categorie'] ? '-' . $filtres['categorie'] : '';

        return $this->csv($lignes, 'commandes-' . $section . $suffixe . '-' . now()->format('Y-m-d') . '.csv',
            $filtres['categorie'] ? (Categorie::COLONNES[$filtres['categorie']] ?? []) : []);
    }

    public function show(string $source, int $id): View
    {
        return view('admin.commandes.show', [
            'commande' => $this->commandes->trouver($source, $id),
            'brut' => $this->commandes->source($source)->brut($id),
            'traitement' => Traitement::de($source, $id),
            'traitePar' => Journal::dernier('commande', "$source:$id"),
            'historique' => Journal::historique('commande', "$source:$id"),
        ]);
    }

    public function edit(string $source, int $id): View
    {
        $src = $this->commandes->source($source);

        return view('admin.commandes.edit', [
            'commande' => $this->commandes->trouver($source, $id),
            'brut' => $src->brut($id),
            'champs' => $src->champsModifiables(),
        ]);
    }

    public function update(Request $request, string $source, int $id): RedirectResponse
    {
        $src = $this->commandes->source($source);
        $this->commandes->trouver($source, $id);

        $regles = collect($src->champsModifiables())->map(function ($libelle, $colonne) {
            return match (true) {
                $colonne === 'email' || str_ends_with($colonne, '_email') => ['nullable', 'email', 'max:255'],
                in_array($colonne, ['montant', 'prix_formule', 'montant_total', 'acompte', 'amount', 'amount_paid', 'nombre_personnes', 'places_reservees'], true) => ['nullable', 'numeric', 'min:0'],
                in_array($colonne, ['notes_admin', 'commentaire', 'message', 'notes'], true) => ['nullable', 'string', 'max:5000'],
                default => ['nullable', 'string', 'max:255'],
            };
        })->all();

        $valeurs = $request->validate($regles);
        $src->modifier($id, $valeurs);
        Journal::noter('commande.modifiee', 'commande', "$source:$id", null, array_keys($valeurs));

        return redirect()->route('admin.commandes.show', [$source, $id])->with('succes', 'Commande modifiée.');
    }

    public function statut(Request $request, string $source, int $id): RedirectResponse
    {
        $request->validate(['statut' => ['required', Rule::in(Statut::TOUS)]]);
        $commande = $this->commandes->trouver($source, $id);

        $this->commandes->source($source)->ecrireStatut($id, $request->statut);
        self::journaliserStatut($source, $id, $request->statut, $commande['statut'] ?? null);

        return back()->with('succes', "Commande {$commande['numero']} : statut « " . Statut::libelle($request->statut) . ' ».');
    }

    /** Statut de traitement (à traiter, en cours, contacté, traitée) : admin et commercial. */
    public function traitement(Request $request, string $source, int $id): RedirectResponse
    {
        $request->validate(['etat' => ['required', Rule::in(array_keys(Traitement::ETATS))]]);
        $commande = $this->commandes->trouver($source, $id);
        Traitement::ecrire($source, $id, $request->etat);
        Journal::noter('commande.traitement', 'commande', "$source:$id", 'Traitement : « ' . Traitement::ETATS[$request->etat] . ' »');

        return back()->with('succes', "Commande {$commande['numero']} : « " . Traitement::ETATS[$request->etat] . ' ».');
    }

    private static function journaliserStatut(string $source, int $id, string $statut, ?string $avant): void
    {
        if ($statut === $avant) {
            return;
        }
        $action = match ($statut) {
            Statut::VALIDE => 'commande.paiement_valide',
            Statut::ANNULE => 'commande.paiement_annule',
            default => 'commande.paiement_attente',
        };
        Journal::noter($action, 'commande', "$source:$id", null, ['avant' => $avant, 'apres' => $statut]);
    }

    /**
     * Action groupée sur les commandes cochées : valider, mettre en attente, annuler ou supprimer.
     * lignes[] = « source:id » (ex. inscriptions:12).
     */
    public function masse(Request $request): RedirectResponse
    {
        // « Appliquer à tous les résultats du filtre » : on recalcule la liste avec les mêmes filtres que la page
        if ($request->boolean('tous')) {
            parse_str((string) $request->input('requete', ''), $requete);
            $sousRequete = Request::create('/', 'GET', $requete);
            $lignes = $this->commandes->filtrer($this->commandes->section($this->section($sousRequete)), $this->filtres($sousRequete));
            $request->merge(['lignes' => $lignes->map(fn ($l) => $l['source'] . ':' . $l['id'])->all()]);
        }

        $donnees = $request->validate([
            'action' => ['required', Rule::in([...Statut::TOUS, 'supprimer'])],
            'lignes' => ['required', 'array', 'min:1', 'max:5000'],
            'lignes.*' => ['required', 'string', 'regex:/^[a-z\-]+:\d+$/'],
        ], ['lignes.required' => 'Cochez au moins une commande.']);

        // Supprimer : administrateurs ; valider / mettre en attente / annuler : permission « valider un paiement »
        $this->authorize($donnees['action'] === 'supprimer' ? 'commandes.supprimer' : 'commandes.valider-paiement');

        $faites = 0;
        $erreurs = 0;
        foreach (array_unique($donnees['lignes']) as $ligne) {
            [$cle, $id] = explode(':', $ligne);
            try {
                $source = $this->commandes->source($cle);
                if ($donnees['action'] === 'supprimer') {
                    $source->supprimer((int) $id);
                    Journal::noter('commande.supprimee', 'commande', "$cle:$id");
                } else {
                    $avant = rescue(fn () => $this->commandes->trouver($cle, (int) $id)['statut'] ?? null, null, false);
                    $source->ecrireStatut((int) $id, $donnees['action']);
                    self::journaliserStatut($cle, (int) $id, $donnees['action'], $avant);
                }
                $faites++;
            } catch (\Throwable $e) {
                report($e);
                $erreurs++;
            }
        }

        $quoi = $donnees['action'] === 'supprimer' ? 'supprimée(s)' : '« ' . Statut::libelle($donnees['action']) . ' »';
        $message = "{$faites} commande(s) {$quoi}." . ($erreurs ? " {$erreurs} n'ont pas pu être traitées." : '');

        return back()->with($erreurs ? 'erreur' : 'succes', $message);
    }

    public function destroy(string $source, int $id): RedirectResponse
    {
        $commande = $this->commandes->trouver($source, $id);
        $this->commandes->source($source)->supprimer($id);
        Journal::noter('commande.supprimee', 'commande', "$source:$id", 'Commande ' . $commande['numero'] . ' supprimée');

        return back()->with('succes', "Commande {$commande['numero']} supprimée.");
    }

    // ---------------------------------------------------------------

    private function section(Request $request): string
    {
        $section = (string) $request->query('section', 'entreprises');

        return array_key_exists($section, CommandeService::SECTIONS) ? $section : 'entreprises';
    }

    private function filtres(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        return [
            'q' => trim((string) $request->query('q', '')),
            // Par défaut, on met en avant les commandes à traiter (« En attente ») ; « tous » affiche tout.
            'statut' => match (true) {
                $request->query('statut') === 'tous' => null,
                in_array($request->query('statut'), Statut::TOUS, true) => $request->query('statut'),
                default => Statut::ATTENTE,
            },
            'categorie' => array_key_exists((string) $request->query('categorie'), Categorie::pour($this->section($request))) ? $request->query('categorie') : null,
            'du' => $date($request->query('du')),
            'au' => $date($request->query('au')),
            'tri' => in_array($request->query('tri'), CommandeService::TRIS, true) ? $request->query('tri') : 'date',
            'sens' => $request->query('sens') === 'asc' ? 'asc' : 'desc',
        ];
    }

    /** Export CSV lisible par Excel (UTF-8 avec BOM, séparateur « ; »). */
    public static function csv(Collection $lignes, string $fichier, array $colonnes = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($lignes, $colonnes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['N° commande', 'Type', 'Catégorie', 'Client', 'Entreprise', 'E-mail', 'Téléphone',
                'Service / Formation', 'Participants', 'Montant (FCFA)', 'Statut paiement', 'Statut en base', 'Date', 'Précisions', ...array_values($colonnes)], ';');

            foreach ($lignes as $l) {
                fputcsv($out, [
                    $l['numero'], $l['source_nom'], $l['categorie_libelle'], $l['client'], $l['entreprise'], $l['email'],
                    $l['telephone'], $l['service'], $l['participants'], number_format((float) $l['montant'], 0, ',', ''),
                    Statut::libelle($l['statut']), $l['statut_brut'], $l['date']?->format('d/m/Y H:i'), $l['precisions'],
                    ...array_map(fn ($cle) => $l['details'][$cle] ?? '', array_keys($colonnes)),
                ], ';');
            }
            fclose($out);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
