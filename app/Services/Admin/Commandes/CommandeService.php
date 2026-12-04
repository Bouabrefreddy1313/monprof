<?php

namespace App\Services\Admin\Commandes;

use App\Services\Admin\Commandes\Sources;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Couche unique d'accès aux commandes du dashboard.
 *
 * Elle réunit toutes les tables de commandes des deux espaces (voir sources()),
 * les met au même format, et fournit récapitulatif, recherche, filtres, tri et pagination.
 * Les vues et les contrôleurs ne lisent jamais les tables directement.
 */
class CommandeService
{
    /** Onglets de la page Commandes (voir Categorie::SECTIONS pour leur contenu). */
    public const SECTIONS = [
        'entreprises' => 'Entreprises',
        'particuliers' => 'Particuliers',
        'soutien' => 'Soutien scolaire',
        'autres' => 'Autres services',
    ];

    public const TRIS = ['numero', 'client', 'service', 'montant', 'statut', 'date'];

    /** @var array<string, Source>|null */
    private ?array $sources = null;

    private ?Collection $cache = null;

    /** @return array<string, Source> */
    public function sources(): array
    {
        return $this->sources ??= collect([
            // Entreprises
            new Sources\ProCommandes(),
            new Sources\DevisConvertis(),
            new Sources\SurMesureConvertis(),
            // Particuliers
            new Sources\Inscriptions(),
            // Les demandes de prestation (contacts) sont des prospects : rubrique Leads, plus Commandes
            new Sources\Reservations(),
            new Sources\CommandesSoutien(),
            new Sources\DemandesSoutien(),
            new Sources\PaiementsVideos(),
            new Sources\PaiementsEnLigne(),
            new Sources\CommandesBonsCadeaux(),
        ])->keyBy(fn (Source $s) => $s->cle())->all();
    }

    public function source(string $cle): Source
    {
        return $this->sources()[$cle] ?? throw new NotFoundHttpException("Type de commande inconnu : {$cle}");
    }

    /** Toutes les commandes des deux espaces. */
    public function toutes(): Collection
    {
        return $this->cache ??= collect($this->sources())
            ->flatMap(fn (Source $s) => $s->lignes())
            // L'onglet dépend de la catégorie (ex. Petits Bilingues -> Soutien scolaire)
            ->map(fn (array $l) => ['section' => Categorie::section($l['categorie'])] + $l)
            ->values();
    }

    public function oublier(): void
    {
        $this->cache = null;
    }

    public function section(string $section): Collection
    {
        return $this->toutes()->where('section', $section)->values();
    }

    /** Commandes de certaines sources seulement (ex. la rubrique Bons). */
    public function depuisSources(array $cles): Collection
    {
        return $this->toutes()->whereIn('source', $cles)->values();
    }

    /** Nombre de commandes par section (badges des onglets). */
    public function compteurs(): array
    {
        $parSection = $this->toutes()->countBy('section');

        return collect(self::SECTIONS)->mapWithKeys(fn ($l, $s) => [$s => $parSection[$s] ?? 0])->all();
    }

    /** Nombre de commandes par catégorie d'un espace (badges des sous-onglets), dans l'ordre des catégories. */
    public function compteursCategories(string $section): array
    {
        $parCategorie = $this->section($section)->countBy('categorie');

        return collect(Categorie::pour($section))->mapWithKeys(fn ($l, $c) => [$c => $parCategorie[$c] ?? 0])->all();
    }

    /**
     * Récapitulatif des paiements sur TOUT le dashboard (toutes sections).
     */
    public function recapitulatif(?Collection $lignes = null): array
    {
        $lignes ??= $this->toutes();
        $par = fn (string $statut) => $lignes->where('statut', $statut);

        return [
            Statut::VALIDE => ['nombre' => $par(Statut::VALIDE)->count(), 'montant' => $par(Statut::VALIDE)->sum('montant')],
            Statut::ATTENTE => ['nombre' => $par(Statut::ATTENTE)->count(), 'montant' => $par(Statut::ATTENTE)->sum('montant')],
            Statut::ANNULE => ['nombre' => $par(Statut::ANNULE)->count(), 'montant' => $par(Statut::ANNULE)->sum('montant')],
            'total' => ['nombre' => $lignes->count(), 'montant' => $lignes->sum('montant')],
        ];
    }

    /**
     * Applique recherche, filtres et tri.
     *
     * $filtres : q, statut, du, au, categorie, tri, sens
     */
    public function filtrer(Collection $lignes, array $filtres): Collection
    {
        $q = Str::lower(trim((string) ($filtres['q'] ?? '')));
        if ($q !== '') {
            $lignes = $lignes->filter(function (array $l) use ($q) {
                $texte = Str::lower(implode(' ', [
                    $l['numero'], $l['client'], $l['entreprise'], $l['email'], $l['telephone'], $l['service'],
                    $l['precisions'], $l['source_nom'], $l['categorie_libelle'],
                ]));

                return str_contains($texte, $q)
                    // Téléphone saisi avec ou sans espaces
                    || ($l['telephone'] && str_contains(preg_replace('/\D/', '', $l['telephone']), preg_replace('/\D/', '', $q) ?: '§'));
            });
        }

        if (in_array($filtres['statut'] ?? null, Statut::TOUS, true)) {
            $lignes = $lignes->where('statut', $filtres['statut']);
        }

        if (! empty($filtres['categorie'])) {
            $lignes = $lignes->where('categorie', $filtres['categorie']);
        }

        if (! empty($filtres['du'])) {
            $du = Carbon::parse($filtres['du'])->startOfDay();
            $lignes = $lignes->filter(fn ($l) => $l['date'] && $l['date']->gte($du));
        }
        if (! empty($filtres['au'])) {
            $au = Carbon::parse($filtres['au'])->endOfDay();
            $lignes = $lignes->filter(fn ($l) => $l['date'] && $l['date']->lte($au));
        }

        $tri = in_array($filtres['tri'] ?? null, self::TRIS, true) ? $filtres['tri'] : 'date';
        $desc = ($filtres['sens'] ?? 'desc') !== 'asc';

        $cle = match ($tri) {
            'date' => fn ($l) => $l['date']?->timestamp ?? 0,
            'montant' => fn ($l) => (float) $l['montant'],
            'client', 'service' => fn ($l) => Str::lower(Str::ascii((string) $l[$tri])),
            default => fn ($l) => $l[$tri],
        };

        return $lignes->sortBy($cle, SORT_REGULAR, $desc)->values();
    }

    public function paginer(Collection $lignes, int $parPage = 20): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $lignes->forPage($page, $parPage)->values(),
            $lignes->count(),
            $parPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        ))->withQueryString();
    }

    /** Commande au format commun, ou 404. */
    public function trouver(string $cle, int $id): array
    {
        return $this->source($cle)->ligne($id) ?? throw new NotFoundHttpException('Commande introuvable.');
    }
}
