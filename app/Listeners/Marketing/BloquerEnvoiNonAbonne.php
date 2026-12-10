<?php

namespace App\Listeners\Marketing;

use App\Mail\Marketing\MarketingMailable;
use App\Models\Marketing\Contact;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;

/**
 * Garde-fou : un e-mail marketing n'est jamais envoyé à une adresse dont le contact
 * est désabonné, en rebond ou invalide (même supprimé). Retourner false annule l'envoi.
 * Les e-mails du site (sans en-tête X-Mkt-Type) ne sont pas concernés.
 */
class BloquerEnvoiNonAbonne
{
    public function handle(MessageSending $event): ?bool
    {
        if (! $event->message->getHeaders()->has(MarketingMailable::ENTETE_TYPE)) {
            return null;
        }

        $adresses = collect([...$event->message->getTo(), ...$event->message->getCc(), ...$event->message->getBcc()])
            ->map(fn ($adresse) => Contact::normaliserEmail($adresse->getAddress()));

        $bloquees = Contact::withTrashed()
            ->whereIn('email', $adresses)
            ->where('statut', '!=', 'abonne')
            ->pluck('email');

        if ($bloquees->isNotEmpty()) {
            Log::info('Marketing : envoi bloqué vers une adresse non abonnée', ['emails' => $bloquees->all()]);

            return false;
        }

        return null;
    }
}
