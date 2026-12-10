<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Contact;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sélection des destinataires d'une campagne.
 *
 * Ciblage : ['tous' => bool, 'tags' => [], 'listes' => [], 'exclure_tags' => [], 'exclure_listes' => []]
 * Un contact est inclus s'il a un des tags OU est dans une des listes (ou « tous »),
 * puis exclu s'il a un tag exclu OU est dans une liste exclue. Uniquement les abonnés.
 */
class Ciblage
{
    public static function requete(array $ciblage): Builder
    {
        $tags = array_map('intval', $ciblage['tags'] ?? []);
        $listes = array_map('intval', $ciblage['listes'] ?? []);
        $exclureTags = array_map('intval', $ciblage['exclure_tags'] ?? []);
        $exclureListes = array_map('intval', $ciblage['exclure_listes'] ?? []);

        $requete = Contact::query()->envoyables();

        if (empty($ciblage['tous'])) {
            if (! $tags && ! $listes) {
                return $requete->whereRaw('1 = 0');
            }

            $requete->where(function (Builder $q) use ($tags, $listes) {
                if ($tags) {
                    $q->orWhereHas('tags', fn ($t) => $t->whereIn('mkt_tags.id', $tags));
                }
                if ($listes) {
                    $q->orWhereHas('listes', fn ($l) => $l->whereIn('mkt_lists.id', $listes));
                }
            });
        }

        if ($exclureTags) {
            $requete->whereDoesntHave('tags', fn ($t) => $t->whereIn('mkt_tags.id', $exclureTags));
        }
        if ($exclureListes) {
            $requete->whereDoesntHave('listes', fn ($l) => $l->whereIn('mkt_lists.id', $exclureListes));
        }

        return $requete;
    }

    public static function compter(array $ciblage): int
    {
        return self::requete($ciblage)->count();
    }
}
