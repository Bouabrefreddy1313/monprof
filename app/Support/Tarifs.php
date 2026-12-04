<?php

namespace App\Support;

use App\Models\Tarifs\Groupe;
use App\Models\Tarifs\Offre;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Lecture des tarifs gérés dans le dashboard, pour les pages publiques.
 *
 * Si les tables n'existent pas encore (migration non lancée) ou qu'aucun tarif n'est défini
 * pour une page, disponible() renvoie false et la page affiche ses anciens tarifs écrits en dur.
 */
final class Tarifs
{
    /** Pages publiques dont les tarifs sont gérés : slug => [rubrique, libellé, URL]. */
    public const PAGES = [
        'primaire' => ['soutien', 'Primaire', '/particuliers/primaire'],
        'soutien-collège' => ['soutien', 'Collège', '/particuliers/soutien-collège'],
        'lycee-sous' => ['soutien', 'Lycée', '/particuliers/lycee-sous'],
        'accompagnement' => ['soutien', 'Accompagnement DYS', '/particuliers/accompagnement'],
        'methode' => ['soutien', 'Méthodologie', '/particuliers/methode'],
        'petit' => ['bilingues', 'Les Petits Bilingues', '/particuliers/petit'],
    ];

    private static array $cache = [];

    public static function disponible(string $page): bool
    {
        return self::offres($page)->isNotEmpty();
    }

    /** Offres actives d'une page (avec leurs formules actives), dans l'ordre. */
    public static function offres(string $page): Collection
    {
        if (! array_key_exists($page, self::$cache)) {
            try {
                self::$cache[$page] = Schema::hasTable('tarif_offres')
                    ? Offre::with(['formules' => fn ($q) => $q->where('actif', true), 'groupe'])
                        ->where('page', $page)->where('actif', true)->orderBy('ordre')->orderBy('id')->get()
                        ->filter(fn (Offre $o) => $o->formules->isNotEmpty())->values()
                    : collect();
            } catch (\Throwable $e) {
                report($e);
                self::$cache[$page] = collect();
            }
        }

        return self::$cache[$page];
    }

    /** Groupes actifs d'une page (Petits Bilingues) avec leurs offres actives. */
    public static function groupes(string $page): Collection
    {
        $offres = self::offres($page)->groupBy('groupe_id');

        return Groupe::where('page', $page)->where('actif', true)->orderBy('ordre')->orderBy('id')->get()
            ->each(fn (Groupe $g) => $g->setRelation('offres', $offres->get($g->id, collect())->values()))
            ->filter(fn (Groupe $g) => $g->offres->isNotEmpty())
            ->values();
    }

    public static function fcfa(?int $montant): string
    {
        return number_format((int) $montant, 0, ',', ' ');
    }

    /** Pages d'activités existantes dont seuls les prix sont gérés (le reste de la page ne change pas). */
    public const PAGES_ACTIVITES = [
        'musique' => 'Musique et chant', 'sportenf' => 'Sport enfants', 'codage' => 'Codage et robotique',
        'cabine' => 'Cabine à lire', 'bouge' => 'Bouge ta grammaire', 'minimetier' => 'Mini-métiers', 'sport-adulte' => 'Sport adulte',
    ];

    private static array $prix = [];

    /**
     * Prix d'une formule d'une page d'activité, modifiable dans le dashboard.
     * $defaut est le prix écrit dans la page : il s'applique si la formule n'est pas en base.
     */
    public static function prix(string $page, string $libelle, string $detail, int $defaut): int
    {
        if (! array_key_exists($page, self::$prix)) {
            try {
                self::$prix[$page] = Schema::hasTable('tarif_formules')
                    ? \Illuminate\Support\Facades\DB::table('tarif_formules')
                        ->join('tarif_offres', 'tarif_offres.id', '=', 'tarif_formules.offre_id')
                        ->where('tarif_offres.page', $page)->where('tarif_formules.actif', true)
                        ->get(['tarif_formules.libelle_inscription', 'tarif_formules.detail', 'tarif_formules.prix'])
                        ->mapWithKeys(fn ($f) => [$f->libelle_inscription . '|' . $f->detail => (int) $f->prix])->all()
                    : [];
            } catch (\Throwable $e) {
                report($e);
                self::$prix[$page] = [];
            }
        }

        return self::$prix[$page][$libelle . '|' . $detail] ?? $defaut;
    }

    public static function prixFcfa(string $page, string $libelle, string $detail, int $defaut): string
    {
        return self::fcfa(self::prix($page, $libelle, $detail, $defaut));
    }

    /** Vide les caches (après une modification dans le dashboard, dans la même requête). */
    public static function oublier(): void
    {
        self::$cache = [];
        self::$prix = [];
    }
}
