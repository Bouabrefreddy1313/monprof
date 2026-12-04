<?php

namespace App\Services\Admin\Commandes;

/**
 * Statut de paiement harmonisé pour toutes les commandes du dashboard.
 *
 * Chaque table stocke ses propres valeurs (validée, vendue, ACCEPTED, pending, annule...).
 * Les sources les ramènent à l'une de ces trois valeurs.
 */
final class Statut
{
    public const VALIDE = 'valide';
    public const ATTENTE = 'en_attente';
    public const ANNULE = 'annule';

    public const TOUS = [self::VALIDE, self::ATTENTE, self::ANNULE];

    public static function libelle(string $statut): string
    {
        return match ($statut) {
            self::VALIDE => 'Validé',
            self::ANNULE => 'Annulé',
            default => 'En attente',
        };
    }

    /** Classes Tailwind du badge. */
    public static function badge(string $statut): string
    {
        return match ($statut) {
            self::VALIDE => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::ANNULE => 'bg-red-50 text-red-700 ring-red-600/20',
            default => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        };
    }

    /**
     * Ramène une valeur brute quelconque à un statut harmonisé.
     * Sert de filet de sécurité : chaque source peut affiner.
     */
    public static function depuis(?string $brut): string
    {
        $v = mb_strtolower(trim((string) $brut));

        $valides = ['validée', 'validee', 'validé', 'valide', 'vendue', 'vendu', 'terminée', 'terminee', 'complete',
            'completed', 'accepted', 'paye', 'payé', 'payée', 'acompte_paye', 'confirme', 'confirmé', 'verified',
            'utilise', 'utilisé', 'used', 'active', 'actif', 'success', 'succes', 'paid'];
        $annules = ['annulée', 'annulee', 'annulé', 'annule', 'annul', 'rejetée', 'rejetee', 'rejeté', 'rejected',
            'refused', 'refusee', 'refusée', 'echec', 'échec', 'failed', 'cancelled', 'canceled', 'expired'];

        if (in_array($v, $valides, true)) {
            return self::VALIDE;
        }
        if (in_array($v, $annules, true)) {
            return self::ANNULE;
        }

        return self::ATTENTE;
    }
}
