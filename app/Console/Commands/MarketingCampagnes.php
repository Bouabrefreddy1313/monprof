<?php

namespace App\Console\Commands;

use App\Services\Marketing\EnvoiCampagnes;
use Illuminate\Console\Command;

/**
 * Ancien nom de marketing:lancer-programmees (même traitement). N'est plus planifiée :
 * c'est marketing:lancer-programmees qui tourne chaque minute.
 */
class MarketingCampagnes extends Command
{
    protected $signature = 'marketing:campagnes';

    protected $description = 'Planifie les envois des campagnes marketing (programmées et en cours)';

    public function handle(): int
    {
        EnvoiCampagnes::traiter();

        return self::SUCCESS;
    }
}
