<?php

namespace App\Services\Admin\Commandes;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Statut de traitement d'une commande (table commande_suivis), distinct du statut de paiement :
 * où en est l'équipe avec ce client (à traiter, en cours de traitement, client contacté, traitée).
 */
final class Traitement
{
    public const ETATS = [
        'a_traiter' => 'À traiter',
        'en_cours' => 'En cours de traitement',
        'contacte' => 'Client contacté',
        'traite' => 'Traitée',
    ];

    public const BADGES = [
        'a_traiter' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'en_cours' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'contacte' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20',
        'traite' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    ];

    private static ?array $tous = null;

    /** États enregistrés : « source:id » => état (une requête par page). */
    public static function tous(): array
    {
        if (self::$tous === null) {
            self::$tous = Schema::hasTable('commande_suivis')
                ? DB::table('commande_suivis')->get(['source', 'source_id', 'etat'])
                    ->mapWithKeys(fn ($s) => [$s->source . ':' . $s->source_id => $s->etat])->all()
                : [];
        }

        return self::$tous;
    }

    public static function de(string $source, int $id): string
    {
        return self::tous()[$source . ':' . $id] ?? 'a_traiter';
    }

    public static function ecrire(string $source, int $id, string $etat): void
    {
        DB::table('commande_suivis')->updateOrInsert(['source' => $source, 'source_id' => $id], ['etat' => $etat, 'updated_at' => now(), 'created_at' => now()]);
        self::$tous = null;
    }
}
