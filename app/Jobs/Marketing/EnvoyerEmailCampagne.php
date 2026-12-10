<?php

namespace App\Jobs\Marketing;

use App\Mail\Marketing\CampagneMail;
use App\Models\Marketing\EmailSend;
use App\Services\Marketing\EnvoiEmail;
use App\Services\Marketing\QuotaEnvoi;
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
        $envoi = EmailSend::with(['campagne', 'contact'])->find($this->envoiId);
        if (! $envoi || $envoi->statut !== 'en_attente') {
            return;
        }

        $campagne = $envoi->campagne;
        $contact = $envoi->contact;

        // Campagne en pause (ou annulée) : l'e-mail sera replanifié à la reprise.
        if (! $campagne || $campagne->statut !== 'en_cours') {
            $envoi->forceFill(['programme_pour' => null])->save();

            return;
        }

        // Le contact doit être encore abonné au moment de l'envoi.
        if (! $contact || ! $contact->peutRecevoir()) {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : contact désabonné, en rebond ou supprimé.'])->save();

            return;
        }

        // Plafond journalier atteint : reporté (replanifié demain par marketing:campagnes).
        if (QuotaEnvoi::atteint()) {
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
