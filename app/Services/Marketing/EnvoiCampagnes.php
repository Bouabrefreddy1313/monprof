<?php

namespace App\Services\Marketing;

use App\Jobs\Marketing\EnvoyerEmailCampagne;
use App\Mail\Marketing\NotificationCampagne;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\EmailSend;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Orchestration des envois de campagnes (appelée chaque minute par marketing:lancer-programmees).
 *
 * Règles :
 *  - au plus « emails_per_campaign » e-mails par campagne et par jour ;
 *  - au plus « daily_limit » e-mails marketing par jour, tous envois confondus ;
 *  - uniquement dans la plage horaire et les jours autorisés (PlageEnvoi), le reste est reporté au prochain créneau ;
 *  - un job par destinataire, espacés de « delay_seconds » ;
 *  - un contact ne reçoit jamais deux fois la même campagne (unique campaign_id + contact_id, réservations atomiques) ;
 *  - une campagne programmée en retard de plus de 24 h (cron arrêté) n'est pas envoyée : elle passe en pause avec une alerte.
 */
class EnvoiCampagnes
{
    public static function traiter(): void
    {
        // 1. Campagnes programmées arrivées à échéance
        Campagne::where('statut', 'programmee')->where('programmee_le', '<=', now())->orderBy('programmee_le')->get()
            ->each(fn (Campagne $campagne) => self::lancerProgrammee($campagne));

        // 2. E-mails bloqués en file depuis trop longtemps : à replanifier
        FileEnvoi::debloquer();

        // 3. Lot suivant de chaque campagne en cours
        Campagne::where('statut', 'en_cours')->orderBy('envoyee_le')->get()
            ->each(fn (Campagne $campagne) => self::planifierLot($campagne));
    }

    /** Une campagne programmée dont l'heure est passée : retard, occurrence récurrente ou lancement. */
    public static function lancerProgrammee(Campagne $campagne): void
    {
        $retardMax = (int) config('marketing.retard_max_heures', 24);

        // Cron arrêté trop longtemps : pas d'envoi automatique, alerte « l'envoyer maintenant ? »
        if ($campagne->programmee_le->lt(now()->subHours($retardMax))) {
            Campagne::whereKey($campagne->id)->where('statut', 'programmee')->update(['statut' => 'en_pause', 'updated_at' => now()]);

            return;
        }

        if ($campagne->estRecurrente()) {
            self::lancerOccurrence($campagne);

            return;
        }

        // Réservation atomique : si la commande tourne deux fois, une seule la démarre.
        $reservee = Campagne::whereKey($campagne->id)->where('statut', 'programmee')->update(['statut' => 'en_cours', 'updated_at' => now()]);
        if ($reservee) {
            self::demarrer($campagne->fresh());
        }
    }

    /**
     * Campagne récurrente : crée la copie de cette occurrence (« [nom] — 15/12/2026 »), l'envoie,
     * puis avance le modèle à l'occurrence suivante (ou arrête la récurrence après la date de fin).
     */
    public static function lancerOccurrence(Campagne $modele): ?Campagne
    {
        $occurrence = $modele->programmee_le->copy();
        $suivante = $modele->occurrenceSuivante($occurrence);
        while ($suivante && $suivante->lte(now())) { // occurrences manquées : on ne rattrape que la dernière
            $suivante = $modele->occurrenceSuivante($suivante);
        }

        $avance = Campagne::whereKey($modele->id)->where('statut', 'programmee')->where('programmee_le', $modele->programmee_le)
            ->update($suivante
                ? ['programmee_le' => $suivante, 'updated_at' => now()]
                : ['statut' => 'brouillon', 'programmee_le' => null, 'recurrence_active' => false, 'updated_at' => now()]);
        if (! $avance) {
            return null; // déjà traitée par une autre exécution
        }

        $copie = $modele->replicate(['statut', 'programmee_le', 'envoyee_le', 'terminee_le', 'annulee_le', 'total_destinataires',
            'recurrence', 'recurrence_active', 'notifie_demarrage_le', 'notifie_fin_le']);
        $copie->nom = mb_substr($modele->nom . ' — ' . Fuseau::local($occurrence)->format('d/m/Y'), 0, 255);
        $copie->parent_id = $modele->id;
        $copie->statut = 'en_cours';
        $copie->programmee_le = $occurrence;
        $copie->save();

        self::demarrer($copie);

        return $copie;
    }

    /**
     * Crée un envoi « en attente » par destinataire (ciblage recalculé maintenant : nouveaux contacts inclus,
     * désabonnés exclus) puis met en file le premier lot. Renvoie le nombre de destinataires.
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

        $campagne = $campagne->fresh();
        if ($campagne->programmee_le) {
            self::notifier($campagne, 'demarrage');
        }
        self::planifierLot($campagne);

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
            $termine = Campagne::whereKey($campagne->id)->where('statut', 'en_cours')->update(['statut' => 'terminee', 'terminee_le' => now(), 'updated_at' => now()]);
            if ($termine && $campagne->programmee_le) {
                self::notifier($campagne->fresh(), 'fin');
            }

            return 0;
        }

        $nombre = min(self::placesCampagneAujourdhui($campagne), FileEnvoi::placesGlobalesAujourdhui());
        if ($nombre <= 0) {
            return 0;
        }

        $envois = (clone $restantes)->whereNull('programme_pour')->orderBy('id')->limit($nombre)->get();

        return FileEnvoi::planifier($envois, EnvoyerEmailCampagne::class);
    }

    /** Arrête une campagne en cours ou en pause : les e-mails pas encore partis sont annulés. */
    public static function annuler(Campagne $campagne): int
    {
        if (! in_array($campagne->statut, ['en_cours', 'en_pause'], true)) {
            return 0;
        }

        return DB::transaction(function () use ($campagne) {
            $campagne->forceFill(['statut' => 'annulee', 'annulee_le' => now()])->save();

            return $campagne->envois()->where('statut', 'en_attente')
                ->update(['statut' => 'annule', 'erreur' => 'Non envoyé : campagne annulée.', 'updated_at' => now()]);
        });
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

    /** « environ 36 minutes », « environ 2 h 10 », « environ 3 jours » (rythme, plafonds et plage horaire). */
    public static function dureeEstimee(int $destinataires): string
    {
        $jours = self::joursNecessaires($destinataires);
        if ($jours > 1) {
            return 'environ ' . $jours . ' jours (' . min(Parametres::get('emails_per_campaign'), Parametres::get('daily_limit')) . ' e-mails par jour au maximum)';
        }
        $minutes = max(1, (int) ceil(max(0, $destinataires - 1) * Parametres::get('delay_seconds') / 60));

        return 'environ ' . ($minutes < 60 ? $minutes . ' minute' . ($minutes > 1 ? 's' : '') : intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT));
    }

    /** Résumé de fin : envoyés, échecs, non envoyés, reportés à un autre jour que celui du démarrage. */
    public static function resume(Campagne $campagne): array
    {
        $envois = $campagne->envois();
        $jourDepart = $campagne->envoyee_le ? Fuseau::local($campagne->envoyee_le)->copy()->endOfDay()->setTimezone(config('app.timezone')) : null;

        return [
            'destinataires' => $campagne->total_destinataires,
            'envoyes' => (clone $envois)->where('statut', 'envoye')->count(),
            'echecs' => (clone $envois)->where('statut', 'echec')->count(),
            'annules' => (clone $envois)->where('statut', 'annule')->count(),
            'reportes' => $jourDepart ? (clone $envois)->where('statut', 'envoye')->where('envoye_le', '>', $jourDepart)->count() : 0,
        ];
    }

    /**
     * E-mail à l'administrateur (adresse des Paramètres), sur la file « default » :
     * hors plafond marketing (ce n'est pas un MarketingMailable, il n'est pas journalisé dans mkt_envois).
     */
    public static function notifier(Campagne $campagne, string $moment): void
    {
        $colonne = $moment === 'fin' ? 'notifie_fin_le' : 'notifie_demarrage_le';
        $adresse = Parametres::texte('email_notifications');
        if (! $adresse || ! filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        // Une seule notification par moment, même si deux exécutions se chevauchent.
        if (! Campagne::whereKey($campagne->id)->whereNull($colonne)->update([$colonne => now()])) {
            return;
        }

        try {
            Mail::to($adresse)->queue((new NotificationCampagne($campagne, $moment, $moment === 'fin' ? self::resume($campagne) : []))->onQueue('default'));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
