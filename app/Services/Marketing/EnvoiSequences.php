<?php

namespace App\Services\Marketing;

use App\Jobs\Marketing\EnvoyerEmailSequence;
use App\Models\Marketing\Contact;
use App\Models\Marketing\EmailSend;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\SequenceSubscription;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Séquences automatiques : inscriptions, déclencheurs et envois (marketing:sequences, chaque minute).
 */
class EnvoiSequences
{
    // ================= Inscriptions

    /**
     * Inscrit un contact à une séquence. Refusé si la séquence est inactive ou sans étape,
     * si le contact n'est pas abonné, ou s'il est déjà inscrit à cette séquence (inscription en cours).
     */
    public static function inscrire(Contact $contact, Sequence $sequence, string $origine): ?SequenceSubscription
    {
        if (! $sequence->actif || ! $contact->peutRecevoir()) {
            return null;
        }

        $premiere = $sequence->etapes()->first();
        if (! $premiere) {
            return null;
        }

        $dejaInscrit = SequenceSubscription::where('sequence_id', $sequence->id)
            ->where('contact_id', $contact->id)
            ->where('statut', 'active')
            ->exists();
        if ($dejaInscrit) {
            return null;
        }

        $debut = now();

        return SequenceSubscription::create([
            'contact_id' => $contact->id,
            'sequence_id' => $sequence->id,
            'etape_actuelle' => 0,
            'demarree_le' => $debut,
            'prochain_envoi_le' => $premiere->dateEnvoi($debut),
            'statut' => 'active',
            'origine' => $origine,
        ]);
    }

    /**
     * Inscrit plusieurs contacts.
     *
     * @return array{0: int, 1: int} [inscrits, ignorés]
     */
    public static function inscrirePlusieurs(iterable $contactIds, Sequence $sequence, string $origine): array
    {
        $inscrits = 0;
        $ignores = 0;
        foreach (Contact::whereIn('id', collect($contactIds)->all())->cursor() as $contact) {
            self::inscrire($contact, $sequence, $origine) ? $inscrits++ : $ignores++;
        }

        return [$inscrits, $ignores];
    }

    // ================= Déclencheurs

    /** Tags nouvellement ajoutés à des contacts (fiche, actions groupées, import, campagne, tunnel). */
    public static function tagsAjoutes(iterable $contactIds, iterable $tagIds): void
    {
        self::declencher('tag_ajoute', $contactIds, $tagIds, 'tag');
    }

    /** Contacts nouvellement ajoutés à des listes. */
    public static function listesRejointes(iterable $contactIds, iterable $listeIds): void
    {
        self::declencher('inscription_liste', $contactIds, $listeIds, 'liste');
    }

    /** Inscription via un formulaire de tunnel (branché à l'étape Tunnels). */
    public static function formulaireTunnel(Contact $contact, int $formulaireId): void
    {
        self::declencher('formulaire_tunnel', [$contact->id], [$formulaireId], 'tunnel');
    }

    private static function declencher(string $declencheur, iterable $contactIds, iterable $ids, string $origine): void
    {
        $contactIds = collect($contactIds)->filter()->unique()->values();
        $ids = collect($ids)->filter()->unique()->values();
        if ($contactIds->isEmpty() || $ids->isEmpty()) {
            return;
        }

        Sequence::where('actif', true)
            ->where('declencheur', $declencheur)
            ->whereIn('declencheur_id', $ids)
            ->get()
            ->each(fn (Sequence $sequence) => self::inscrirePlusieurs($contactIds, $sequence, $origine));
    }

    // ================= Envois

    public static function traiter(): void
    {
        FileEnvoi::debloquer();
        self::preparerEnvoisDus();
        self::planifier();
    }

    /** Inscriptions dont la prochaine étape est due : crée l'envoi correspondant. */
    public static function preparerEnvoisDus(): void
    {
        SequenceSubscription::with('sequence')
            ->where('statut', 'active')
            ->whereNotNull('prochain_envoi_le')
            ->where('prochain_envoi_le', '<=', now())
            ->whereHas('sequence', fn ($q) => $q->where('actif', true))
            ->orderBy('prochain_envoi_le')
            ->limit(1000)
            ->get()
            ->each(function (SequenceSubscription $inscription) {
                $etape = $inscription->prochaineEtape();
                if (! $etape) {
                    $inscription->planifierSuite(); // plus d'étape : terminée

                    return;
                }

                try {
                    EmailSend::create([
                        'contact_id' => $inscription->contact_id,
                        'sequence_step_id' => $etape->id,
                        'sequence_subscription_id' => $inscription->id,
                        'statut' => 'en_attente',
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Envoi déjà créé pour cette étape.
                }

                // En cours d'envoi : la date de l'étape suivante sera calculée après l'envoi.
                $inscription->forceFill(['prochain_envoi_le' => null])->save();
            });
    }

    /** Met en file les e-mails de séquence en attente, dans la limite du plafond journalier. */
    public static function planifier(): int
    {
        $places = FileEnvoi::placesGlobalesAujourdhui();
        if ($places <= 0) {
            return 0;
        }

        $envois = EmailSend::whereNotNull('sequence_step_id')
            ->where('statut', 'en_attente')
            ->whereNull('programme_pour')
            ->whereHas('inscription.sequence', fn ($q) => $q->where('actif', true))
            ->orderBy('id')
            ->limit($places)
            ->get();

        return FileEnvoi::planifier($envois, EnvoyerEmailSequence::class);
    }
}
