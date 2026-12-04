<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Rubrique « Demandes de devis » (espace entreprises).
 *
 * Deux types de demandes :
 *  - devis      : pro_demande_devis     (bouton « Demander un devis » d'une fiche cours)
 *  - sur-mesure : pro_formation_clients (formulaire « Formation sur-mesure »)
 *
 * Statut d'une demande : nouvelle -> en_cours -> envoyee -> acceptee (devient une commande à traiter dans
 * Commandes › Entreprises, où se saisit le montant) ou refusee.
 */
class DevisController extends Controller
{
    public const STATUTS = ['nouvelle' => 'Nouvelle', 'en_cours' => 'En cours', 'envoyee' => 'Devis envoyé', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée'];

    private const TYPES = [
        'devis' => [
            'table' => 'pro_demande_devis',
            'libelle' => 'Demandes de devis',
            'singulier' => 'demande de devis',
            'prefixe' => 'DEV',
            'champs' => [
                'prenom' => ['Prénom', ['nullable', 'string', 'max:255']],
                'nom' => ['Nom', ['required', 'string', 'max:255']],
                'email' => ['E-mail', ['required', 'email', 'max:255']],
                'numero' => ['Téléphone', ['required', 'string', 'max:50']],
                'ville' => ['Ville', ['nullable', 'string', 'max:255']],
                'cours_id' => ['Formation demandée', ['nullable', 'integer', 'exists:pro_cours,id']],
            ],
        ],
        'sur-mesure' => [
            'table' => 'pro_formation_clients',
            'libelle' => 'Formations sur-mesure',
            'singulier' => 'demande de formation sur-mesure',
            'prefixe' => 'SUR',
            'champs' => [
                'entreprise' => ['Entreprise', ['nullable', 'string', 'max:255']],
                'civilite' => ['Civilité', ['required', 'in:Monsieur,Madame,Autre']],
                'prenom' => ['Prénom', ['required', 'string', 'max:255']],
                'nom' => ['Nom', ['required', 'string', 'max:255']],
                'email' => ['E-mail', ['required', 'email', 'max:255']],
                'telephone' => ['Téléphone', ['required', 'string', 'max:50']],
                'titre' => ['Formation souhaitée', ['required', 'string', 'max:255']],
                'periode' => ['Période', ['required', 'string', 'max:255']],
                'nombre_personnes' => ['Nombre de participants', ['required', 'integer', 'min:1']],
                'besoins' => ['Besoins', ['required', 'string', 'max:5000']],
            ],
        ],
    ];

    public function index(Request $request): View
    {
        $type = $this->type($request->query('type', 'devis'));
        $statut = array_key_exists((string) $request->query('statut'), self::STATUTS) ? $request->query('statut') : null;
        $q = trim((string) $request->query('q', ''));

        $requete = $this->requete($type);
        if ($statut) {
            $requete->where($this->cfg($type)['table'] . '.statut', $statut);
        }
        if ($q !== '') {
            $t = $this->cfg($type)['table'];
            $requete->where(function ($w) use ($q, $t, $type) {
                foreach (['nom', 'prenom', 'email', $type === 'devis' ? 'numero' : 'telephone'] as $col) {
                    $w->orWhere("$t.$col", 'like', "%$q%");
                }
                if ($type === 'devis') {
                    $w->orWhere('pro_cours.titre', 'like', "%$q%");
                } else {
                    $w->orWhere("$t.entreprise", 'like', "%$q%")->orWhere("$t.titre", 'like', "%$q%");
                }
            });
        }

        $compteurs = [];
        foreach (array_keys(self::TYPES) as $t) {
            $compteurs[$t] = DB::table($this->cfg($t)['table'])->where('statut', 'nouvelle')->count();
        }

        return view('admin.devis.index', [
            'type' => $type,
            'types' => collect(self::TYPES)->map(fn ($c) => $c['libelle'])->all(),
            'cfg' => $this->cfg($type),
            'compteurs' => $compteurs,
            'statuts' => self::STATUTS,
            'filtres' => ['q' => $q, 'statut' => $statut],
            'demandes' => $requete->orderByDesc($this->cfg($type)['table'] . '.created_at')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(string $type): View
    {
        $type = $this->type($type);

        return view('admin.devis.form', ['type' => $type, 'cfg' => $this->cfg($type), 'demande' => null, 'coursTitre' => null]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $type = $this->type($type);
        $valeurs = $request->validate($this->regles($type));

        $id = DB::table($this->cfg($type)['table'])->insertGetId($valeurs + [
            'statut' => 'nouvelle',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.devis.show', [$type, $id])->with('succes', 'Demande ajoutée.');
    }

    public function show(string $type, int $id): View
    {
        $type = $this->type($type);

        return view('admin.devis.show', [
            'type' => $type,
            'cfg' => $this->cfg($type),
            'demande' => $this->trouver($type, $id),
            'statuts' => self::STATUTS,
        ]);
    }

    public function edit(string $type, int $id): View
    {
        $type = $this->type($type);
        $demande = $this->trouver($type, $id);

        return view('admin.devis.form', [
            'type' => $type,
            'cfg' => $this->cfg($type),
            'demande' => $demande,
            'coursTitre' => $demande->cours_titre ?? null,
        ]);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $type = $this->type($type);
        $this->trouver($type, $id);

        $valeurs = $request->validate($this->regles($type) + ['notes_admin' => ['nullable', 'string', 'max:5000']]);
        DB::table($this->cfg($type)['table'])->where('id', $id)->update($valeurs + ['updated_at' => now()]);

        return redirect()->route('admin.devis.show', [$type, $id])->with('succes', 'Demande modifiée.');
    }

    /**
     * Devis accepté par le client : la demande devient une commande « en attente » dans Commandes › Entreprises.
     * Le montant se saisit dans Commandes (aucun montant dans la rubrique Formations).
     */
    public function accepter(string $type, int $id): RedirectResponse
    {
        $type = $this->type($type);
        $demande = $this->trouver($type, $id);

        DB::table($this->cfg($type)['table'])->where('id', $id)->update([
            'statut' => 'acceptee',
            'statut_paiement' => $demande->statut_paiement ?? Statut::ATTENTE,
            'converti_le' => $demande->converti_le ?? now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.commandes.edit', [$type, $id])
            ->with('succes', 'Devis accepté : la commande est créée dans « Commandes – À traiter ». Indiquez ici le montant convenu.');
    }

    /** Changer le statut du suivi (nouvelle, en cours, envoyé, refusée). Une demande acceptée remise en cours quitte les commandes. */
    public function statut(Request $request, string $type, int $id): RedirectResponse
    {
        $type = $this->type($type);
        $this->trouver($type, $id);
        $request->validate(['statut' => ['required', Rule::in(['nouvelle', 'en_cours', 'envoyee', 'refusee'])]]);

        DB::table($this->cfg($type)['table'])->where('id', $id)->update([
            'statut' => $request->statut,
            'updated_at' => now(),
        ]);

        return back()->with('succes', 'Demande : « ' . self::STATUTS[$request->statut] . ' ».');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $type = $this->type($type);
        $this->trouver($type, $id);
        DB::table($this->cfg($type)['table'])->where('id', $id)->delete();

        return redirect()->route('admin.devis.index', ['type' => $type])->with('succes', 'Demande supprimée.');
    }

    public function exporter(Request $request): StreamedResponse
    {
        $type = $this->type($request->query('type', 'devis'));
        $cfg = $this->cfg($type);
        $lignes = $this->requete($type)->orderByDesc($cfg['table'] . '.created_at')->get();

        return response()->streamDownload(function () use ($lignes, $cfg, $type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $cols = array_keys($cfg['champs']);
            fputcsv($out, array_merge(['N°'], array_map(fn ($c) => $cfg['champs'][$c][0], $cols), ['Statut', 'Date']), ';');
            foreach ($lignes as $l) {
                $valeurs = array_map(fn ($c) => $c === 'cours_id' ? ($l->cours_titre ?? $l->cours_id) : $l->$c, $cols);
                fputcsv($out, array_merge([$cfg['prefixe'] . '-' . str_pad($l->id, 4, '0', STR_PAD_LEFT)], $valeurs,
                    [self::STATUTS[$l->statut] ?? $l->statut, \Illuminate\Support\Carbon::parse($l->created_at)->format('d/m/Y H:i')]), ';');
            }
            fclose($out);
        }, Str::slug($cfg['libelle']) . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Recherche de formations entreprises (champ « Formation demandée »). */
    public function rechercherCours(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            DB::table('pro_cours')->where('titre', 'like', "%$q%")->orderBy('titre')->limit(20)->get(['id', 'titre'])
        );
    }

    // ---------------------------------------------------------------

    private function type(?string $type): string
    {
        return array_key_exists((string) $type, self::TYPES) ? $type : throw new NotFoundHttpException();
    }

    private function cfg(string $type): array
    {
        return self::TYPES[$type];
    }

    private function regles(string $type): array
    {
        return collect($this->cfg($type)['champs'])->map(fn ($c) => $c[1])->all();
    }

    private function requete(string $type): \Illuminate\Database\Query\Builder
    {
        $t = $this->cfg($type)['table'];
        $q = DB::table($t)->select("$t.*");
        if ($type === 'devis') {
            $q->leftJoin('pro_cours', 'pro_cours.id', '=', "$t.cours_id")->addSelect('pro_cours.titre as cours_titre');
        }

        return $q;
    }

    private function trouver(string $type, int $id): object
    {
        return $this->requete($type)->where($this->cfg($type)['table'] . '.id', $id)->first()
            ?? throw new NotFoundHttpException('Demande introuvable.');
    }
}
