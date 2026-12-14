<?php

namespace App\Jobs\Marketing;

use App\Mail\Marketing\SequenceMail;
use App\Models\Marketing\EmailSend;
use App\Services\Marketing\EnvoiEmail;
use App\Services\Marketing\PlageEnvoi;
use App\Services\Marketing\QuotaEnvoi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Envoie UN e-mail d'étape de séquence à UN destinataire, puis planifie l'étape suivante.
 */
class EnvoyerEmailSequence implements ShouldQueue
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
        $envoi = EmailSend::with(['etape.sequence', 'inscription', 'contact'])->find($this->envoiId);
        if (! $envoi || $envoi->statut !== 'en_attente') {
            return;
        }

        $etape = $envoi->etape;
        $inscription = $envoi->inscription;
        $contact = $envoi->contact;

        // Étape supprimée ou inscription arrêtée : rien à envoyer.
        if (! $etape || ! $inscription || $inscription->statut !== 'active') {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : étape supprimée ou inscription arrêtée.'])->save();
            $inscription?->planifierSuite();

            return;
        }

        // Séquence désactivée : l'e-mail repartira à la réactivation.
        if (! $etape->sequence->actif) {
            $envoi->forceFill(['programme_pour' => null])->save();

            return;
        }

        // Contact plus abonné : envoi annulé et séquence arrêtée.
        if (! $contact || ! $contact->peutRecevoir()) {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : contact désabonné, en rebond ou supprimé.'])->save();
            $inscription->arreter();

            return;
        }

        // Plafond journalier atteint : reporté (replanifié demain par marketing:sequences).
        if (QuotaEnvoi::atteint() || ! PlageEnvoi::estAutorise(now())) { // ou hors plage horaire : prochain créneau
            $envoi->forceFill(['programme_pour' => null])->save();

            return;
        }

        $resultat = EnvoiEmail::executer($envoi, $contact, new SequenceMail($etape, $contact, $envoi->id), 'sequence', $etape->sequence_id);

        if ($resultat === 'rebond' || $resultat === 'annule') {
            $inscription->arreter();

            return;
        }

        $inscription->planifierSuite();
    }

    /** Après 3 échecs : statut échec, et la séquence passe à l'étape suivante. */
    public function failed(Throwable $e): void
    {
        $envoi = EmailSend::with(['etape', 'inscription', 'contact'])->find($this->envoiId);
        if ($envoi && $envoi->statut === 'en_attente') {
            EnvoiEmail::echec($envoi, $e->getMessage(), 'sequence', $envoi->etape?->sequence_id, $envoi->etape?->objet);
            $envoi->inscription?->planifierSuite();
        }
    }
}
