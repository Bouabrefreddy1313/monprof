<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Send newsletter campaigns. La commande tourne chaque jour à 9h00,
        // mais le scope `needsCampaign` (Subscriber) garantit qu'un abonné ne
        // reçoit un nouvel email que si le dernier envoi date de plus de 10 jours.
        $schedule->command('newsletter:send-campaigns')->dailyAt('09:00');

        // Témoin de passage du cron, affiché dans /marketing/settings.
        $schedule->call(fn () => Cache::put('mkt_planificateur_vu', now()->toIso8601String(), now()->addDay()))
            ->everyMinute()
            ->name('marketing:temoin-planificateur');

        // Marketing : visites de tunnels de plus de 12 mois supprimées chaque dimanche à 3 h
        $schedule->command('marketing:nettoyer')->weeklyOn(0, '03:00')->withoutOverlapping(30);

        // Séquences marketing (avant les campagnes : leurs e-mails J+N sont prioritaires sur le plafond du jour).
        $schedule->command('marketing:sequences')
            ->everyMinute()
            ->withoutOverlapping(5);

        // Campagnes marketing : lance les campagnes programmées (et récurrentes) et met en file le lot suivant,
        // dans la plage horaire autorisée. Remplace marketing:campagnes (toujours disponible à la main).
        $schedule->command('marketing:lancer-programmees')
            ->everyMinute()
            ->withoutOverlapping(5);

        // File d'attente (QUEUE_CONNECTION=database) : Hostinger mutualisé n'a pas de Supervisor,
        // le cron lance donc un worker chaque minute qui s'arrête quand la file est vide.
        // Mails du site ("default") avant les envois marketing ("marketing").
        // withoutOverlapping(5) : le verrou expire après 5 min si un worker est tué en cours de route.
        $schedule->command('queue:work --queue=default,' . config('marketing.queue') . ' --stop-when-empty --max-time=50 --tries=3')
            ->everyMinute()
            ->withoutOverlapping(5);
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
