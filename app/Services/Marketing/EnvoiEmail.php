<?php

namespace App\Services\Marketing;

use App\Mail\Marketing\MarketingMailable;
use App\Models\Marketing\Contact;
use App\Models\Marketing\EmailSend;
use App\Models\Marketing\Envoi;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Envoi d'UN e-mail marketing à UN destinataire (jamais de CC/BCC groupé), commun aux
 * campagnes et aux séquences : envoi SMTP, détection des rebonds, journal du plafond journalier.
 */
class EnvoiEmail
{
    /**
     * @return string « envoye », « annule » (garde-fou désabonnement) ou « rebond » (adresse refusée)
     *
     * @throws TransportExceptionInterface erreur SMTP temporaire : le job doit réessayer
     */
    public static function executer(EmailSend $envoi, Contact $contact, MarketingMailable $mail, string $type, ?int $referenceId): string
    {
        try {
            $resultat = Mail::to($contact->email)->send($mail);
        } catch (TransportExceptionInterface $e) {
            // Adresse refusée : pas de nouvelle tentative, le contact passe en « rebond ».
            if (self::estUnRebond($e)) {
                $contact->forceFill(['statut' => 'rebond'])->save();
                self::echec($envoi, $e->getMessage(), $type, $referenceId, $mail->sujet);

                return 'rebond';
            }

            throw $e;
        }

        // Annulé par le garde-fou BloquerEnvoiNonAbonne.
        if ($resultat === null) {
            $envoi->forceFill(['statut' => 'annule', 'erreur' => 'Non envoyé : adresse désabonnée.'])->save();

            return 'annule';
        }

        $envoi->forceFill(['statut' => 'envoye', 'envoye_le' => now(), 'erreur' => null])->save();
        $contact->forceFill(['last_email_at' => now()])->save();
        self::journaliser($envoi, $contact->email, $mail->sujet, 'envoye', $type, $referenceId);

        return 'envoye';
    }

    /** Statut « échec » avec le message d'erreur, et trace dans le journal. */
    public static function echec(EmailSend $envoi, string $erreur, string $type, ?int $referenceId, ?string $sujet = null): void
    {
        $envoi->forceFill(['statut' => 'echec', 'erreur' => Str::limit($erreur, 1000)])->save();
        self::journaliser($envoi, $envoi->contact?->email ?? '', $sujet, 'echec', $type, $referenceId, $erreur);
    }

    /**
     * Adresse refusée définitivement par le serveur du destinataire (code 550/551/553
     * sur l'adresse). Les refus liés à l'expéditeur (quota, spam) ne comptent pas.
     */
    public static function estUnRebond(Throwable $e): bool
    {
        $message = Str::lower($e->getMessage());
        $codeAdresse = in_array((int) $e->getCode(), [550, 551, 553], true) || preg_match('/\b55[013]\b|5\.1\.[0-9]+/', $message);
        $motsAdresse = Str::contains($message, [
            'user unknown', 'unknown user', 'no such user', 'does not exist', 'mailbox unavailable', 'mailbox not found',
            'recipient address rejected', 'invalid recipient', 'address rejected', 'not found', '5.1.1', '5.1.10',
        ]);

        return $codeAdresse && $motsAdresse;
    }

    private static function journaliser(EmailSend $envoi, string $email, ?string $sujet, string $statut, string $type, ?int $referenceId, ?string $erreur = null): void
    {
        Envoi::create([
            'type' => $type,
            'reference_id' => $referenceId,
            'contact_id' => $envoi->contact_id,
            'email' => $email,
            'sujet' => Str::limit((string) $sujet, 250, ''),
            'statut' => $statut,
            'erreur' => $erreur ? Str::limit($erreur, 1000) : null,
            'envoye_at' => now(),
        ]);
    }
}
