<?php

namespace App\Services\Marketing;

use App\Mail\Marketing\MarketingMailable;
use App\Models\Marketing\Envoi;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Envoi immédiat d'un e-mail de test (page Paramètres, aperçu de campagne).
 * Compte dans le plafond journalier et apparaît dans le journal des envois.
 */
class EnvoiTest
{
    /** @return array{0: bool, 1: string} [succès, message à afficher] */
    public static function envoyer(string $email, MarketingMailable $mail): array
    {
        if (QuotaEnvoi::atteint()) {
            return [false, 'Le plafond journalier d\'e-mails marketing est atteint (' . QuotaEnvoi::limite() . '). Réessayez demain ou augmentez le plafond.'];
        }

        try {
            $envoye = Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            self::journaliser($email, $mail->sujet, 'echec', $e->getMessage());

            return [false, 'Échec de l\'envoi à ' . $email . '. Réponse du serveur : ' . Str::limit($e->getMessage(), 400)];
        }

        // Envoi annulé par le garde-fou BloquerEnvoiNonAbonne.
        if ($envoye === null) {
            return [false, 'Envoi bloqué : ' . $email . ' correspond à un contact désabonné, en rebond ou invalide.'];
        }

        self::journaliser($email, $mail->sujet, 'envoye');

        return [true, 'E-mail de test envoyé à ' . $email . '. Vérifiez la boîte de réception (et les spams).'];
    }

    private static function journaliser(string $email, string $sujet, string $statut, ?string $erreur = null): void
    {
        Envoi::create([
            'type' => 'test',
            'email' => $email,
            'sujet' => Str::limit($sujet, 250, ''),
            'statut' => $statut,
            'erreur' => $erreur ? Str::limit($erreur, 1000) : null,
            'envoye_at' => now(),
        ]);
    }
}
