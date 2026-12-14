<?php

namespace App\Mail\Marketing;

use App\Models\Marketing\Campagne;
use App\Services\Marketing\Fuseau;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notification à l'administrateur : une campagne programmée démarre / est terminée.
 * E-mail interne : pas un MarketingMailable (hors plafond journalier marketing), file « default ».
 */
class NotificationCampagne extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Campagne $campagne, public string $moment, public array $resume = [])
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->moment === 'fin' ? 'Campagne terminée : ' : 'Campagne démarrée : ') . $this->campagne->nom);
    }

    public function content(): Content
    {
        return new Content(view: 'marketing.emails.notification-campagne', with: [
            'campagne' => $this->campagne,
            'moment' => $this->moment,
            'resume' => $this->resume,
            'date' => Fuseau::long($this->moment === 'fin' ? ($this->campagne->terminee_le ?? now()) : ($this->campagne->envoyee_le ?? now())),
            'lien' => route('marketing.campagnes.show', $this->campagne),
        ]);
    }
}
