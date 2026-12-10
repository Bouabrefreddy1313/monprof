<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Contact;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports CSV du module marketing (UTF-8 avec BOM et « ; » : s'ouvrent directement dans Excel).
 */
class ExportContacts
{
    public static function telecharger(Builder $requete): StreamedResponse
    {
        $entetes = ['E-mail', 'Prénom', 'Nom', 'Téléphone', 'Entreprise', 'Poste', 'Ville', 'Statut', 'Source', 'Tags', 'Listes', 'Ajouté le'];

        return self::csv('contacts-' . now()->format('Y-m-d-His') . '.csv', $entetes, function ($sortie) use ($requete) {
            $requete->with(['tags', 'listes'])->chunk(500, function ($contacts) use ($sortie) {
                foreach ($contacts as $contact) {
                    /** @var Contact $contact */
                    fputcsv($sortie, [
                        $contact->email,
                        $contact->prenom,
                        $contact->nom,
                        $contact->telephone,
                        $contact->entreprise,
                        $contact->poste,
                        $contact->ville,
                        $contact->libelleStatut(),
                        Contact::SOURCES[$contact->source] ?? $contact->source,
                        $contact->tags->pluck('nom')->join(', '),
                        $contact->listes->pluck('nom')->join(', '),
                        $contact->created_at?->format('d/m/Y H:i'),
                    ], ';');
                }
            });
        });
    }

    /** Réponse CSV en flux : $remplir reçoit le pointeur de sortie. */
    public static function csv(string $nomFichier, array $entetes, callable $remplir): StreamedResponse
    {
        return response()->streamDownload(function () use ($entetes, $remplir) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, $entetes, ';');
            $remplir($sortie);
            fclose($sortie);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
