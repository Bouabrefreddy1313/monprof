<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demandes de soutien scolaire (table reponses, ancien /voirsoutien).
 * statut : 0 = à traiter, 1 = confirmée ; etat : vendu / annule.
 * Pas de montant en base : la colonne Montant reste à 0.
 */
class DemandesSoutien extends Source
{
    public function cle(): string { return 'demandes-soutien'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Demande de soutien scolaire'; }
    protected function prefixe(): string { return 'SOU'; }
    protected function table(): string { return 'reponses'; }

    protected function requete(): Builder
    {
        return DB::table('reponses')->select('reponses.*');
    }

    protected function convertir(object $r): array
    {
        $statut = match (true) {
            $r->etat === 'annule' => Statut::ANNULE,
            $r->etat === 'vendu' => Statut::VALIDE,
            default => Statut::ATTENTE,
        };

        return $this->ligneCommune($r, [
            'categorie' => Categorie::SOUTIEN,
            'categorie_libelle' => Categorie::libelle(Categorie::SOUTIEN),
            'client' => self::nomComplet($r->prenom, $r->nom),
            'email' => $r->email,
            'telephone' => $r->telephone,
            'service' => $r->cours ? Str::ucfirst(str_replace('_', ' ', $r->cours)) : 'Soutien scolaire',
            'montant' => 0.0,
            'statut' => $statut,
            'statut_brut' => ($r->statut ? 'confirmée' : 'à traiter') . ($r->etat ? ' / ' . $r->etat : ''),
            'precisions' => collect([
                $r->niveau_scolaire ? 'Niveau : ' . $r->niveau_scolaire : null,
                $r->choix ? 'Formule : ' . $r->choix : null,
                $r->jour ? 'Jour : ' . $r->jour : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => [
                'eleve' => self::nomComplet($r->prenom, $r->nom),
                'niveau' => Categorie::lisible($r->niveau_scolaire),
                'programme' => Categorie::lisible($r->cours),
                'lieu' => Categorie::lisible($r->choix),
                'jours' => Categorie::lisible($r->jour),
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, match ($statut) {
            Statut::VALIDE => ['statut' => 1, 'etat' => 'vendu'],
            Statut::ANNULE => ['etat' => 'annule'],
            default => ['statut' => 0, 'etat' => null],
        });
    }

    public function champsModifiables(): array
    {
        return ['nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'E-mail', 'telephone' => 'Téléphone',
            'niveau_scolaire' => 'Niveau scolaire', 'cours' => 'Cours', 'choix' => 'Formule',
            'jour' => 'Jour', 'commentaire' => 'Commentaire'];
    }
}
