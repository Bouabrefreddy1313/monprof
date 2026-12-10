<?php

namespace App\Services\Marketing;

/**
 * Formats d'affichage du module marketing (français : « 57,1 % », « 1 250 »).
 */
class Format
{
    /** Taux en pourcentage, une décimale si utile : 57,1 % · 50 % · « — » sans base. */
    public static function pourcent(int|float $valeur, int|float $total): string
    {
        if (! $total) {
            return '—';
        }

        $texte = number_format(round($valeur / $total * 100, 1), 1, ',', ' ');

        return preg_replace('/,0$/', '', $texte) . ' %';
    }

    public static function nombre(int|float $valeur): string
    {
        return number_format($valeur, 0, ',', ' ');
    }
}
