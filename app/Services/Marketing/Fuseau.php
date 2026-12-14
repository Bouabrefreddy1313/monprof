<?php

namespace App\Services\Marketing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Fuseau horaire du dashboard marketing (config marketing.fuseau, Africa/Abidjan).
 * L'application et la base sont en UTC : on convertit à la saisie et à l'affichage.
 * (Abidjan est à UTC+0 toute l'année, mais la conversion reste explicite.)
 */
class Fuseau
{
    public static function nom(): string
    {
        return config('marketing.fuseau', 'Africa/Abidjan');
    }

    /** « 2026-12-15T09:00 » saisi à Abidjan -> instant UTC de l'application. */
    public static function depuisSaisie(string $valeur): Carbon
    {
        return Carbon::parse($valeur, self::nom())->setTimezone(config('app.timezone'));
    }

    /** Instant de l'application -> heure d'Abidjan. */
    public static function local(?\DateTimeInterface $date): ?Carbon
    {
        return $date ? Carbon::instance($date)->setTimezone(self::nom()) : null;
    }

    public static function maintenant(): Carbon
    {
        return now(self::nom());
    }

    /** Valeur d'un champ datetime-local (heure d'Abidjan). */
    public static function pourChamp(?\DateTimeInterface $date): ?string
    {
        return self::local($date)?->format('Y-m-d\TH:i');
    }

    /** « lundi 15 décembre 2026 à 09:00 » (heure d'Abidjan). */
    public static function long(?\DateTimeInterface $date): string
    {
        return $date ? Str::ucfirst(self::local($date)->locale('fr')->translatedFormat('l j F Y \à H:i')) : '—';
    }

    /** « 15/12/2026 à 09:00 » (heure d'Abidjan). */
    public static function court(?\DateTimeInterface $date): string
    {
        return $date ? self::local($date)->format('d/m/Y \à H:i') : '—';
    }

    /** « dans 2 h 15 », « dans 3 j », « il y a 5 min ». */
    public static function compteARebours(?\DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }
        $minutes = (int) round(now()->diffInSeconds($date, false) / 60);
        $absolu = abs($minutes);
        $texte = match (true) {
            $absolu < 1 => 'moins d\'1 min',
            $absolu < 60 => $absolu . ' min',
            $absolu < 1440 => intdiv($absolu, 60) . ' h' . ($absolu % 60 ? ' ' . str_pad((string) ($absolu % 60), 2, '0', STR_PAD_LEFT) : ''),
            default => intdiv($absolu, 1440) . ' j' . (intdiv($absolu % 1440, 60) ? ' ' . intdiv($absolu % 1440, 60) . ' h' : ''),
        };

        return $minutes >= 0 ? 'dans ' . $texte : 'il y a ' . $texte;
    }
}
