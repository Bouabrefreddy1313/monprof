<?php

namespace App\Console\Commands;

use App\Services\Marketing\EnvoiCampagnes;
use Illuminate\Console\Command;

/**
 * Planifiée chaque minute (withoutOverlapping) :
 *  - lance les campagnes programmées arrivées à échéance (ou les met en pause si elles ont plus de 24 h de retard) ;
 *  - crée les occurrences des campagnes récurrentes ;
 *  - met en file le lot suivant des campagnes en cours (plafonds, délai, plage horaire) ;
 *  - passe en « terminée » les campagnes dont tous les envois sont faits.
 * Relancer la commande plusieurs fois ne crée jamais de doublon.
 */
class MarketingLancerProgrammees extends Command
{
    protected $signature = 'marketing:lancer-programmees';

    protected $description = 'Lance les campagnes marketing programmées et planifie les envois en cours';

    public function handle(): int
    {
        EnvoiCampagnes::traiter();

        return self::SUCCESS;
    }
}
