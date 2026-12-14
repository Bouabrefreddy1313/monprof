<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Paramètres d'envoi du dashboard marketing.
 * Valeur en base (mkt_settings) si elle existe, sinon config/marketing.php (.env).
 */
class Parametres
{
    private const CLE_CACHE = 'mkt_settings';

    /** Paramètres modifiables : libellé, aide, bornes et unité. */
    public const DEFINITIONS = [
        'emails_per_campaign' => [
            'libelle' => 'E-mails maximum par campagne',
            'aide' => 'Au-delà, la campagne est découpée sur plusieurs jours.',
            'min' => 1,
            'max' => 1000,
            'unite' => 'e-mails',
        ],
        'delay_seconds' => [
            'libelle' => 'Délai entre deux e-mails',
            'aide' => 'Espacer les envois réduit le risque d\'être classé en spam.',
            'min' => 5,
            'max' => 3600,
            'unite' => 'secondes',
        ],
        'daily_limit' => [
            'libelle' => 'Plafond journalier',
            'aide' => 'Total des e-mails marketing par jour, tous envois confondus (tests compris).',
            'min' => 1,
            'max' => 5000,
            'unite' => 'e-mails / jour',
        ],
    ];

    /** Paramètres texte (programmation) : valeur en base, sinon config/marketing.php. */
    public const TEXTES = ['plage_debut', 'plage_fin', 'jours_envoi', 'email_notifications'];

    public static function texte(string $cle): ?string
    {
        $base = self::enBase()[$cle] ?? null;

        return $base !== null && $base !== '' ? (string) $base : (config("marketing.{$cle}") !== null ? (string) config("marketing.{$cle}") : null);
    }

    /** @param array<string, string|null> $valeurs */
    public static function enregistrerTextes(array $valeurs): void
    {
        foreach (array_intersect_key($valeurs, array_flip(self::TEXTES)) as $cle => $valeur) {
            Setting::updateOrCreate(['cle' => $cle], ['valeur' => $valeur === null ? null : (string) $valeur]);
        }

        Cache::forget(self::CLE_CACHE);
    }

    public static function get(string $cle): int
    {
        return self::tous()[$cle];
    }

    /** @return array<string, int> */
    public static function tous(): array
    {
        $valeurs = [];
        foreach (array_keys(self::DEFINITIONS) as $cle) {
            $valeurs[$cle] = (int) config("marketing.{$cle}");
        }

        foreach (self::enBase() as $cle => $valeur) {
            if (array_key_exists($cle, $valeurs) && is_numeric($valeur)) {
                $valeurs[$cle] = (int) $valeur;
            }
        }

        return $valeurs;
    }

    /** Clés dont la valeur vient de la base (et non du .env). */
    public static function personnalises(): array
    {
        return array_keys(array_intersect_key(self::enBase(), self::DEFINITIONS));
    }

    /** @param array<string, int> $valeurs */
    public static function enregistrer(array $valeurs): void
    {
        foreach (array_intersect_key($valeurs, self::DEFINITIONS) as $cle => $valeur) {
            Setting::updateOrCreate(['cle' => $cle], ['valeur' => (string) (int) $valeur]);
        }

        Cache::forget(self::CLE_CACHE);
    }

    /** @return array<string, string|null> */
    private static function enBase(): array
    {
        try {
            return Cache::rememberForever(self::CLE_CACHE, fn () => Setting::pluck('valeur', 'cle')->all());
        } catch (QueryException) {
            // Table pas encore migrée : on garde les valeurs du .env.
            return [];
        }
    }
}
