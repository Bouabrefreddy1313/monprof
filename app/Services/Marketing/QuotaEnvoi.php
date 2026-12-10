<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Envoi;

/**
 * Plafond journalier des e-mails marketing (paramètre daily_limit).
 */
class QuotaEnvoi
{
    public static function envoyesAujourdhui(): int
    {
        return Envoi::reussis()->aujourdhui()->count();
    }

    public static function limite(): int
    {
        return Parametres::get('daily_limit');
    }

    public static function restant(): int
    {
        return max(0, self::limite() - self::envoyesAujourdhui());
    }

    public static function atteint(): bool
    {
        return self::restant() === 0;
    }
}
