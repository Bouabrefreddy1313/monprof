<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Traçabilité des actions commerciales importantes (table journal_actions) :
 * validation de paiement, changement de statut de commande, relance de lead, bon marqué comme utilisé…
 *
 *   Journal::noter('commande.paiement_valide', 'commande', 'inscriptions:12', 'Paiement validé');
 *   Journal::dernier('commande', 'inscriptions:12')  -> « Traité par Awa K. le 14/12/2026 à 10:32 »
 */
final class Journal
{
    /** Libellés des actions (affichés dans les historiques). */
    public const ACTIONS = [
        'commande.paiement_valide' => 'Paiement validé',
        'commande.paiement_attente' => 'Paiement remis en attente',
        'commande.paiement_annule' => 'Commande annulée',
        'commande.traitement' => 'Statut de traitement modifié',
        'commande.modifiee' => 'Commande modifiée',
        'commande.supprimee' => 'Commande supprimée',
        'lead.statut' => 'Statut du lead modifié',
        'lead.note' => 'Notes du lead modifiées',
        'lead.relance' => 'Lead relancé',
        'lead.converti' => 'Lead converti en client',
        'bon.utilise' => 'Bon marqué comme utilisé',
    ];

    public static function noter(string $action, string $cibleType, string $cibleCle, ?string $libelle = null, array $details = []): void
    {
        try {
            if (! Schema::hasTable('journal_actions')) {
                return;
            }
            $equipe = Equipe::connecte();
            DB::table('journal_actions')->insert([
                'garde' => $equipe?->garde,
                'compte_id' => $equipe?->compte->getAuthIdentifier(),
                'auteur' => $equipe?->nom() ?? 'Système',
                'role' => $equipe?->role,
                'action' => $action,
                'cible_type' => $cibleType,
                'cible_cle' => $cibleCle,
                'libelle' => $libelle ?? (self::ACTIONS[$action] ?? $action),
                'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e); // la traçabilité ne doit jamais bloquer l'action elle-même
        }
    }

    /** Historique d'un élément, du plus récent au plus ancien. */
    public static function historique(string $cibleType, string $cibleCle, int $limite = 20)
    {
        return Schema::hasTable('journal_actions')
            ? DB::table('journal_actions')->where('cible_type', $cibleType)->where('cible_cle', $cibleCle)
                ->orderByDesc('created_at')->orderByDesc('id')->limit($limite)->get()
            : collect();
    }

    /** « Traité par [nom] le [date] » pour la dernière action sur un élément, ou null. */
    public static function dernier(string $cibleType, string $cibleCle): ?string
    {
        $a = self::historique($cibleType, $cibleCle, 1)->first();

        return $a ? 'Traité par ' . $a->auteur . ' le ' . \Illuminate\Support\Carbon::parse($a->created_at)->format('d/m/Y à H:i') : null;
    }
}
