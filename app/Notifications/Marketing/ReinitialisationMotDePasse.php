<?php

namespace App\Notifications\Marketing;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Lien de réinitialisation du mot de passe d'un compte du dashboard marketing.
 */
class ReinitialisationMotDePasse extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = route('marketing.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe – Marketing MonProfChezMoi')
            ->view('marketing.emails.reinitialisation-mot-de-passe', [
                'nom' => $notifiable->nom,
                'url' => $url,
                'expiration' => config('auth.passwords.mkt_users.expire'),
            ]);
    }
}
