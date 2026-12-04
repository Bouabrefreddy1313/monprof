<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demandes de prestation envoyées depuis les pages particuliers (table contacts, ancien /voircontact).
 * États en base : en cours, terminée, vendue, annulée.
 */
class Contacts extends Source
{
    public function cle(): string { return 'prestations'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Demande de prestation'; }
    protected function prefixe(): string { return 'PRE'; }
    protected function table(): string { return 'contacts'; }

    protected function requete(): Builder
    {
        return DB::table('contacts')->select('contacts.*');
    }

    protected function convertir(object $r): array
    {
        $categorie = Categorie::depuisActivite($r->part);

        return $this->ligneCommune($r, [
            'categorie' => $categorie,
            'categorie_libelle' => Categorie::libelle($categorie),
            'client' => $r->nom ?: '—',
            'email' => $r->email,
            'telephone' => $r->numero,
            'service' => $r->part ? Str::ucfirst(str_replace('_', ' ', $r->part)) : 'Prestation',
            'montant' => self::montantTexte($r->prix),
            'statut' => Statut::depuis($r->etat),
            'statut_brut' => $r->etat,
            'precisions' => collect([$r->ville ? 'Ville : ' . $r->ville : null, $r->commentaire ? 'Commentaire : ' . Str::limit($r->commentaire, 60) : null])->filter()->implode(' · ') ?: null,
            'details' => [
                'eleve' => $r->nom ?: null,
                'lieu' => $r->ville ?: null,
                'note' => $r->commentaire ? Str::limit($r->commentaire, 80) : null,
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, ['etat' => match ($statut) {
            Statut::VALIDE => 'vendue',
            Statut::ANNULE => 'annulée',
            default => 'en cours',
        }]);
    }

    public function champsModifiables(): array
    {
        return ['nom' => 'Nom', 'email' => 'E-mail', 'numero' => 'Téléphone', 'ville' => 'Ville',
            'prix' => 'Prix', 'commentaire' => 'Commentaire'];
    }
}
