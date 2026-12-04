<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Equipe;
use App\Services\Admin\Ressources\Registre;
use App\Services\Admin\Ressources\Ressource;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pages « liste / ajouter / voir / modifier / supprimer / exporter » de toutes les tables
 * décrites dans App\Services\Admin\Ressources\Registre.
 */
class RessourceController extends Controller
{
    public function index(Request $request, string $ressource): View|RedirectResponse
    {
        $r = $this->ressource($request, $ressource);
        $filtres = $this->filtres($request, $r);
        $lignes = $r->lister($filtres);

        return view('admin.ressources.index', [
            'r' => $r,
            'lignes' => $lignes,
            'relations' => $r->relations(collect($lignes->items())),
            'filtres' => $filtres,
            'resume' => ($f = $r->resume) ? $f() : [],
        ]);
    }

    public function create(Request $request, string $ressource): View
    {
        $r = $this->ressource($request, $ressource);
        abort_unless($r->peutAjouter(), 404);

        return view('admin.ressources.form', ['r' => $r, 'ligne' => null, 'relations' => []]);
    }

    public function store(Request $request, string $ressource): RedirectResponse
    {
        $r = $this->ressource($request, $ressource);
        abort_unless($r->peutAjouter(), 404);

        $valides = $request->validate($r->regles(null), [], $this->attributs($r));
        $id = $r->creer($r->valeurs($request, $valides, null));

        return redirect()->route('admin.ressources.show', [$r->cle(), $id])->with('succes', ucfirst($r->singulier()) . ' ajouté(e).');
    }

    public function show(Request $request, string $ressource, int $id): View
    {
        $r = $this->ressource($request, $ressource);
        $ligne = $r->trouver($id) ?? abort(404);

        return view('admin.ressources.show', [
            'r' => $r,
            'ligne' => $ligne,
            'relations' => $r->relations(collect([$ligne])),
        ]);
    }

    public function edit(Request $request, string $ressource, int $id): View
    {
        $r = $this->ressource($request, $ressource);
        abort_unless($r->peutModifier(), 404);
        $ligne = $r->trouver($id) ?? abort(404);

        return view('admin.ressources.form', ['r' => $r, 'ligne' => $ligne, 'relations' => $r->relations(collect([$ligne]))]);
    }

    public function update(Request $request, string $ressource, int $id): RedirectResponse
    {
        $r = $this->ressource($request, $ressource);
        abort_unless($r->peutModifier(), 404);
        $ligne = $r->trouver($id) ?? abort(404);

        $valides = $request->validate($r->regles($ligne), [], $this->attributs($r));
        $r->maj($id, $r->valeurs($request, $valides, $ligne));

        return redirect()->route('admin.ressources.show', [$r->cle(), $id])->with('succes', 'Modifications enregistrées.');
    }

    public function destroy(Request $request, string $ressource, int $id): RedirectResponse
    {
        $r = $this->ressource($request, $ressource);
        abort_unless($r->peutSupprimer() && $this->equipe($request)->estAdmin(), 403);
        $ligne = $r->trouver($id) ?? abort(404);

        try {
            $r->supprimer($ligne);
        } catch (QueryException $e) {
            report($e);

            return back()->with('erreur', "Suppression impossible : d'autres données dépendent de cet élément.");
        }

        return redirect()->route('admin.ressources.index', $r->cle())->with('succes', ucfirst($r->singulier()) . ' supprimé(e).');
    }

    public function exporter(Request $request, string $ressource): StreamedResponse
    {
        $r = $this->ressource($request, $ressource);
        $filtres = $this->filtres($request, $r);
        $colonnes = $r->colonnes();
        $masques = $r->masquer_dans_detail ?? [];

        return response()->streamDownload(function () use ($r, $filtres, $colonnes, $masques) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $champs = collect($r->champs())->except(array_merge(array_keys($colonnes), $masques))
                ->reject(fn ($c) => in_array($c['type'] ?? '', ['motdepasse', 'image', 'fichier'], true));
            fputcsv($out, array_merge(['N°'], array_column($colonnes, 'label'), $champs->pluck('label')->all()), ';');

            $page = 1;
            do {
                \Illuminate\Pagination\Paginator::currentPageResolver(fn () => $page);
                $lot = $r->lister($filtres, 500);
                $relations = $r->relations(collect($lot->items()));
                foreach ($lot->items() as $l) {
                    $ligne = [$l->id];
                    foreach ($colonnes as $col => $c) {
                        $ligne[] = $r->texte($l, $col, $c, $relations);
                    }
                    foreach ($champs as $col => $c) {
                        $ligne[] = $r->texte($l, $col, $c, $relations);
                    }
                    fputcsv($out, $ligne, ';');
                }
                $page++;
            } while ($lot->hasMorePages());
            fclose($out);
        }, Str::slug($r->titre()) . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Autocomplétion d'un champ « recherche » (ex. choisir un cours parmi 7 000). */
    public function options(Request $request, string $ressource, string $champ): JsonResponse
    {
        $r = $this->ressource($request, $ressource);
        $c = $r->champs()[$champ] ?? abort(404);
        abort_unless(($c['type'] ?? '') === 'recherche', 404);

        [$table, $affiche] = $c['recherche'];
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            DB::table($table)->where($affiche, 'like', "%{$q}%")->orderBy($affiche)->limit(20)
                ->get(['id', $affiche . ' as titre'])
        );
    }

    // ---------------------------------------------------------------

    private function equipe(Request $request): Equipe
    {
        return $request->attributes->get('equipe') ?? Equipe::connecte();
    }

    /** Charge la ressource et vérifie les droits (rôle requis, commerciaux limités). */
    private function ressource(Request $request, string $cle): Ressource
    {
        $r = Registre::trouver($cle);
        $equipe = $this->equipe($request);

        abort_unless($r->existe(), 404, "La table {$r->table()} n'existe pas encore.");
        abort_if($r->role() === 'superadmin' && ! $equipe->estSuperAdmin(), 403, 'Réservé aux super-administrateurs.');
        abort_if(! $equipe->estAdmin() && ! ($r->commercial ?? false), 403, 'Réservé aux administrateurs.');

        return $r;
    }

    private function filtres(Request $request, Ressource $r): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'f' => collect((array) $request->query('f', []))->only(array_keys($r->filtres()))->map(fn ($v) => is_scalar($v) ? (string) $v : null)->all(),
            'tri' => (string) $request->query('tri', ''),
            'sens' => (string) $request->query('sens', ''),
        ];
    }

    private function attributs(Ressource $r): array
    {
        return collect($r->champs())->map(fn ($c) => mb_strtolower($c['label']))->all();
    }
}
