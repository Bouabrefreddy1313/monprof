<?php

namespace App\Console\Commands;

use App\Services\Marketing\EnvoiCampagnes;
use Illuminate\Console\Command;

/**
 * Lancée chaque minute par le planificateur : démarre les campagnes programmées
 * et met en file d'attente le lot suivant des campagnes en cours.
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
