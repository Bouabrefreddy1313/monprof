<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Réservations de formations (flash, 3h...) de l'espace particuliers.
 * Statuts en base : en_attente, acompte_paye, paye, annule.
 */
class Reservations extends Source
{
    public function cle(): string { return 'reservations'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Réservation de formation'; }
    protected function prefixe(): string { return 'RES'; }
    protected function table(): string { return 'reservations'; }

    protected function requete(): Builder
    {
        return DB::table('reservations')
            ->leftJoin('cours', 'cours.id', '=', 'reservations.cours_id')
            ->select('reservations.*', 'cours.titre as cours_titre');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'categorie' => Categorie::FORMATIONS,
            'categorie_libelle' => Categorie::libelle(Categorie::FORMATIONS),
            'client' => $r->nom ?: '—',
            'email' => $r->email,
            'telephone' => $r->telephone,
            'service' => $r->cours_titre ?: 'Formation',
            'montant' => (float) $r->montant_total,
            'statut' => Statut::depuis($r->statut),
            'statut_brut' => $r->statut,
            'participants' => $r->places_reservees,
            'precisions' => collect([
                $r->formule ? 'Formule ' . $r->formule : null,
                $r->session ? 'Session : ' . $r->session : null,
                $r->statut === 'acompte_paye' ? 'Acompte payé : ' . number_format((float) $r->acompte, 0, ',', ' ') . ' F' : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => [
                'formule' => $r->formule ? ucfirst($r->formule) : null,
                'session' => $r->session ?: 'À choisir',
                'places' => $r->places_reservees,
                'paye' => match ($r->statut) {
                    'paye' => 'Tout (' . number_format((float) $r->montant_total, 0, ',', ' ') . ' F)',
                    'acompte_paye' => 'Acompte ' . number_format((float) $r->acompte, 0, ',', ' ') . ' F',
                    default => 'Rien',
                },
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $valeurs = ['statut' => match ($statut) {
            Statut::VALIDE => 'paye',
            Statut::ANNULE => 'annule',
            default => 'en_attente',
        }];
        if ($statut === Statut::VALIDE) {
            $valeurs['date_paiement_solde'] = DB::raw('COALESCE(date_paiement_solde, NOW())');
        }
        $this->maj($id, $valeurs);
    }

    public function champsModifiables(): array
    {
        return ['nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'ville' => 'Ville',
            'session' => 'Session', 'places_reservees' => 'Places réservées',
            'montant_total' => 'Montant total (FCFA)', 'acompte' => 'Acompte (FCFA)', 'message' => 'Message'];
    }
}
