<?php

namespace App\Console\Commands;

use App\Models\Marketing\VisiteTunnel;
use Illuminate\Console\Command;

/**
 * Lancée chaque semaine : supprime les visites de tunnels de plus de 12 mois
 * (données de navigation conservées un an au maximum).
 */
class MarketingNettoyer extends Command
{
    protected $signature = 'marketing:nettoyer {--mois=12 : Âge maximum des visites conservées}';

    protected $description = 'Supprime les visites de tunnels de plus de 12 mois';

    public function handle(): int
    {
        $mois = max(1, (int) $this->option('mois'));
        $total = 0;

        // Par lots pour ne pas verrouiller la table longtemps
        do {
            $supprimees = VisiteTunnel::where('created_at', '<', now()->subMonths($mois))->limit(5000)->delete();
            $total += $supprimees;
        } while ($supprimees > 0);

        $this->info("{$total} visite(s) de plus de {$mois} mois supprimée(s).");

        return self::SUCCESS;
    }
}
