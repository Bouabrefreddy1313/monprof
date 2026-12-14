<?php

namespace App\Jobs\Marketing;

use App\Mail\Marketing\CampagneMail;
use App\Models\Marketing\EmailSend;
use App\Services\Marketing\EnvoiEmail;
use App\Services\Marketing\PlageEnvoi;
use App\Services\Marketing\QuotaEnvoi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Envoie UN e-mail de campagne à UN destinataire.
 */
class EnvoyerEmailCampagne implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** 3 tentatives en cas d'erreur SMTP temporaire. */
    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $envoiId)
    {
        $this->onQueue(config('marketing.queue'));
    }

    /** Attente avant la 2e puis la 3e tentative (secondes). */
    public function backoff(): array
    {
        return [120, 600];
    }

    public function handle(): void
    {
        // Un même envoi n'est jamais traité deux fois en parallèle (job relancé, double planification).
        $verrou = Cache::lock('mkt-envoi-' . $this->envoiId, 300);
        if (! $verrou->get()) {
            return;
        }

        try {
            $this->envoyer();
        } finally {
            $verrou->release();
        }
    }

    private function envoyer(): void
    {
        $envoi = EmailSend::with(['campagne', 'contact'])->find($this->envoiId);
        if (! $envoi || $envoi->statut !== 'en_attente') {
            return;
        }

        $campagne = $envoi->campagne;
        $contact = $envoi->contact;

        // Campagne annulée : l'e-mail ne partira pas.
        if ($campagne && $campagne->statut === 'annulee') {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : campagne annulée.'])->save();

            return;
        }

        // Campagne en pause : l'e-mail sera replanifié à la reprise.
        if (! $campagne || $campagne->statut !== 'en_cours') {
            $envoi->forceFill(['programme_pour' => null])->save();

            return;
        }

        // Le contact doit être encore abonné au moment de l'envoi.
        if (! $contact || ! $contact->peutRecevoir()) {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : contact désabonné, en rebond ou supprimé.'])->save();

            return;
        }

        // Plafond journalier atteint ou hors plage horaire : reporté au prochain créneau
        // (replanifié automatiquement par marketing:lancer-programmees).
        if (QuotaEnvoi::atteint() || ! PlageEnvoi::estAutorise(now())) {
            $envoi->forceFill(['programme_pour' => null])->save();

            return;
        }

        EnvoiEmail::executer($envoi, $contact, new CampagneMail($campagne, $contact, $envoi->id), 'campagne', $campagne->id);
    }

    /** Après 3 échecs (ou dépassement du délai) : statut échec avec le message d'erreur. */
    public function failed(Throwable $e): void
    {
        $envoi = EmailSend::with(['campagne', 'contact'])->find($this->envoiId);
        if ($envoi && $envoi->statut === 'en_attente') {
            EnvoiEmail::echec($envoi, $e->getMessage(), 'campagne', $envoi->campaign_id, $envoi->campagne?->objet);
        }
    }
}
