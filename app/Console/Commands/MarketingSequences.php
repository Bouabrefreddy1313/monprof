<?php

namespace App\Console\Commands;

use App\Services\Marketing\EnvoiSequences;
use Illuminate\Console\Command;

/**
 * Lancée chaque minute par le planificateur : crée et met en file les e-mails
 * des séquences dont la prochaine étape est due.
 */
class MarketingSequences extends Command
{
    protected $signature = 'marketing:sequences';

    protected $description = 'Planifie les e-mails des séquences automatiques arrivés à échéance';

    public function handle(): int
    {
        EnvoiSequences::traiter();

        return self::SUCCESS;
    }
}
