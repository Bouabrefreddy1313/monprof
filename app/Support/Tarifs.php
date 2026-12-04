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
}
