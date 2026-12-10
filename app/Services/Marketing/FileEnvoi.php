<?php

namespace App\Services\Marketing;

use App\Models\Marketing\EmailSend;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * File d'envoi commune aux campagnes et aux séquences :
 * plafond journalier global et espacement de « delay_seconds » entre deux e-mails.
 */
class FileEnvoi
{
    /** Au-delà, un e-mail resté « en file » sans être parti est replanifié (worker arrêté, tâche perdue…). */
    private const DELAI_BLOCAGE_MINUTES = 120;

    /** Places restantes dans le plafond journalier, moins les e-mails déjà en file. */
    public static function placesGlobalesAujourdhui(): int
    {
        $enFile = EmailSend::where('statut', 'en_attente')->whereNotNull('programme_pour')->count();

        return QuotaEnvoi::restant() - $enFile;
    }

    /**
     * Met les envois en file, un job par e-mail, espacés de « delay_seconds » à la suite
     * du dernier e-mail déjà en file (toutes campagnes et séquences confondues).
     *
     * @param  Collection<int, EmailSend>  $envois
     * @param  class-string  $job  job qui reçoit l'id de l'envoi
     */
    public static function planifier(Collection $envois, string $job): int
    {
        if ($envois->isEmpty()) {
            return 0;
        }

        $delai = Parametres::get('delay_seconds');
        $dernier = EmailSend::where('statut', 'en_attente')->max('programme_pour');
        $heure = $dernier ? Carbon::parse($dernier)->addSeconds($delai)->max(now()) : now();

        foreach ($envois as $envoi) {
            $envoi->forceFill(['programme_pour' => $heure])->save();
            $job::dispatch($envoi->id)->delay($heure);
            $heure = $heure->copy()->addSeconds($delai);
        }

        return $envois->count();
    }

    /** Remet en attente de planification les e-mails bloqués en file depuis trop longtemps. */
    public static function debloquer(): void
    {
        EmailSend::where('statut', 'en_attente')
            ->whereNotNull('programme_pour')
            ->where('programme_pour', '<', now()->subMinutes(self::DELAI_BLOCAGE_MINUTES))
            ->update(['programme_pour' => null]);
    }
}
