<?php

namespace App\Mail\Marketing;

/**
 * E-mail de test envoyé depuis la page Paramètres du dashboard marketing.
 */
class EmailTest extends MarketingMailable
{
    public function __construct(public string $expediteurNom)
    {
        parent::__construct(
            sujet: 'E-mail de test – Monprofchezmoi Marketing',
            preheader: 'Votre configuration SMTP fonctionne.',
        );
    }

    protected function vueHtml(): string
    {
        return 'emails.marketing.test';
    }

    protected function vueTexte(): string
    {
        return 'emails.marketing.test-texte';
    }

    protected function donnees(): array
    {
        return [
            'expediteurNom' => $this->expediteurNom,
            'serveur' => config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'),
            'date' => now()->locale('fr')->translatedFormat('l j F Y à H:i'),
        ];
    }
}
