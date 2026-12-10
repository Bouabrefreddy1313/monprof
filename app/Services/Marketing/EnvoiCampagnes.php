<?php

namespace App\Services\Marketing;

use App\Jobs\Marketing\EnvoyerEmailCampagne;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\EmailSend;
use Illuminate\Support\Facades\DB;

/**
 * Orchestration des envois de campagnes (appelée chaque minute par marketing:campagnes).
 *
 * Règles :
 *  - au plus « emails_per_campaign » e-mails par campagne et par jour ;
 *  - au plus « daily_limit » e-mails marketing par jour, tous envois confondus ;
 *  - un job par destinataire, espacés de « delay_seconds ».
 */
class EnvoiCampagnes
{
    public static function traiter(): void
    {
        // 1. Campagnes programmées arrivées à échéance
        Campagne::where('statut', 'programmee')->where('programmee_le', '<=', now())->get()
            ->each(fn (Campagne $campagne) => self::demarrer($campagne));

        // 2. E-mails bloqués en file depuis trop longtemps : à replanifier
        FileEnvoi::debloquer();

        // 3. Lot suivant de chaque campagne en cours
        Campagne::where('statut', 'en_cours')->orderBy('envoyee_le')->get()
            ->each(fn (Campagne $campagne) => self::planifierLot($campagne));
    }

    /**
     * Crée un envoi « en attente » par destinataire puis met en file le premier lot.
     * Renvoie le nombre de destinataires.
     */
    public static function demarrer(Campagne $campagne): int
    {
        $requete = Ciblage::requete($campagne->ciblage ?? [])->orderBy('id');
        if ($campagne->cible('limiter', false)) {
            $requete->limit(Parametres::get('emails_per_campaign'));
        }

        DB::transaction(function () use ($campagne, $requete) {
            $maintenant = now();
            $requete->pluck('id')->chunk(500)->each(function ($ids) use ($campagne, $maintenant) {
                EmailSend::insertOrIgnore($ids->map(fn ($id) => [
                    'contact_id' => $id,
                    'campaign_id' => $campagne->id,
                    'statut' => 'en_attente',
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ])->all());
            });

            $campagne->forceFill([
                'statut' => 'en_cours',
                'envoyee_le' => $campagne->envoyee_le ?? $maintenant,
                'total_destinataires' => $campagne->envois()->count(),
            ])->save();
        });

        self::planifierLot($campagne->fresh());

        return $campagne->total_destinataires;
    }

    /** Met en file d'attente les e-mails autorisés maintenant pour cette campagne. */
    public static function planifierLot(Campagne $campagne): int
    {
        if ($campagne->statut !== 'en_cours') {
            return 0;
        }

        $restantes = $campagne->envois()->where('statut', 'en_attente');
        if (! (clone $restantes)->exists()) {
            $campagne->forceFill(['statut' => 'terminee', 'terminee_le' => now()])->save();

            return 0;
        }

        $nombre = min(self::placesCampagneAujourdhui($campagne), FileEnvoi::placesGlobalesAujourdhui());
        if ($nombre <= 0) {
            return 0;
        }

        $envois = (clone $restantes)->whereNull('programme_pour')->orderBy('id')->limit($nombre)->get();

        return FileEnvoi::planifier($envois, EnvoyerEmailCampagne::class);
    }

    /** E-mails encore autorisés aujourd'hui pour cette campagne (envoyés ou en file). */
    public static function placesCampagneAujourdhui(Campagne $campagne): int
    {
        $dejaPlanifies = $campagne->envois()
            ->where(fn ($q) => $q->where('envoye_le', '>=', today())
                ->orWhere(fn ($q) => $q->where('statut', 'en_attente')->whereNotNull('programme_pour')))
            ->count();

        return Parametres::get('emails_per_campaign') - $dejaPlanifies;
    }

    /** Estimation du nombre de jours d'envoi pour N destinataires. */
    public static function joursNecessaires(int $destinataires): int
    {
        $parJour = max(1, min(Parametres::get('emails_per_campaign'), Parametres::get('daily_limit')));

        return max(1, (int) ceil($destinataires / $parJour));
    }
}
