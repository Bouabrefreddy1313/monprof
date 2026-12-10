<?php

namespace App\Mail\Marketing;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Base de tous les e-mails marketing.
 *
 * Chaque e-mail fournit une vue HTML (qui étend emails.marketing.layout) ET une vue
 * texte brut (qui étend emails.marketing.layout-texte). Le lien de désinscription est
 * transmis aux deux vues et ajouté dans l'en-tête List-Unsubscribe.
 */
abstract class MarketingMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $sujet,
        public ?string $lienDesinscription = null,
        public ?string $preheader = null,
    ) {
    }

    /** Vue HTML, ex. "emails.marketing.campagne". */
    abstract protected function vueHtml(): string;

    /** Vue texte brut, ex. "emails.marketing.campagne-texte". */
    abstract protected function vueTexte(): string;

    /** Données propres à l'e-mail, en plus de sujet / preheader / lien de désinscription. */
    protected function donnees(): array
    {
        return [];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->sujet);
    }

    public function content(): Content
    {
        return new Content(
            view: $this->vueHtml(),
            text: $this->vueTexte(),
            with: array_merge([
                'sujet' => $this->sujet,
                'preheader' => $this->preheader,
                'lienDesinscription' => $this->lienDesinscription,
                'entreprise' => config('marketing.entreprise'),
            ], $this->donnees()),
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: $this->lienDesinscription ? ['List-Unsubscribe' => '<' . $this->lienDesinscription . '>'] : [],
        );
    }
}
