<?php

namespace App\Services\Marketing;

use Illuminate\Support\Carbon;

/**
 * Plage horaire et jours autorisés pour les e-mails marketing (Paramètres, heure d'Abidjan).
 * Par défaut : 08:00 – 19:00, du lundi au samedi.
 *
 * Utilisée par FileEnvoi (aucun e-mail n'est mis en file hors plage) et par les jobs d'envoi
 * (un e-mail dont l'heure dépasse la plage est reporté au prochain créneau).
 */
class PlageEnvoi
{
    public const JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public static function debut(): string
    {
        return self::heure(Parametres::texte('plage_debut'), '08:00');
    }

    public static function fin(): string
    {
        return self::heure(Parametres::texte('plage_fin'), '19:00');
    }

    /** @return int[] jours ISO autorisés (1 = lundi … 7 = dimanche) */
    public static function jours(): array
    {
        $jours = array_values(array_filter(array_map('intval', explode(',', (string) Parametres::texte('jours_envoi'))), fn ($j) => $j >= 1 && $j <= 7));

        return $jours ?: [1, 2, 3, 4, 5, 6];
    }

    /** L'instant est-il dans un créneau autorisé ? */
    public static function estAutorise(\DateTimeInterface $instant): bool
    {
        $local = Fuseau::local($instant);
        $heure = $local->format('H:i');

        return in_array($local->dayOfWeekIso, self::jours(), true) && $heure >= self::debut() && $heure < self::fin();
    }

    /** L'instant lui-même s'il est autorisé, sinon le début du prochain créneau (en UTC). */
    public static function prochainCreneau(\DateTimeInterface $instant): Carbon
    {
        $instant = Carbon::instance($instant);
        if (self::estAutorise($instant)) {
            return $instant->copy();
        }

        $local = Fuseau::local($instant);
        [$h, $m] = array_map('intval', explode(':', self::debut()));
        for ($i = 0; $i <= 8; $i++) {
            $jour = $local->copy()->startOfDay()->addDays($i);
            $ouverture = $jour->copy()->setTime($h, $m);
            if (in_array($jour->dayOfWeekIso, self::jours(), true) && $ouverture->greaterThan($local)) {
                return $ouverture->setTimezone(config('app.timezone'));
            }
        }

        return $instant->copy(); // aucun jour autorisé (impossible : au moins un jour est imposé)
    }

    /** Fin du créneau du jour de l'instant (heure de fin, en UTC). */
    public static function finDuJour(\DateTimeInterface $instant): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', self::fin()));

        return Fuseau::local($instant)->copy()->setTime($h, $m)->setTimezone(config('app.timezone'));
    }

    /** « 08:00 – 19:00, du lundi au samedi » */
    public static function libelle(): string
    {
        $jours = self::jours();
        $suite = $jours === range(min($jours), max($jours)) && count($jours) > 2;
        $texteJours = $suite
            ? 'du ' . mb_strtolower(self::JOURS[min($jours)]) . ' au ' . mb_strtolower(self::JOURS[max($jours)])
            : implode(', ', array_map(fn ($j) => mb_strtolower(self::JOURS[$j]), $jours));

        return self::debut() . ' – ' . self::fin() . ', ' . $texteJours;
    }

    private static function heure(?string $valeur, string $defaut): string
    {
        return is_string($valeur) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valeur) ? $valeur : $defaut;
    }
}
