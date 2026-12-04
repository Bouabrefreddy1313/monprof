<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Commandes de cours de l'espace particuliers (table orders, ancien /voircours).
 * Une commande dont le cours appartient à une formation est classée « Formations », sinon « Soutien scolaire ».
 * États en base : en_attente, vendue, annulee, terminée (+ etat_vendu_annule : vendu / annule).
 */
class CommandesSoutien extends Source
{
    public function cle(): string { return 'commandes-cours'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Commande de cours'; }
    protected function prefixe(): string { return 'CMD'; }
    protected function table(): string { return 'orders'; }

    protected function requete(): Builder
    {
        return DB::table('orders')
            ->leftJoin('cours', 'cours.id', '=', 'orders.cours_id')
            ->select('orders.*', 'cours.titre as cours_titre', 'cours.formation_id as cours_formation_id');
    }

    protected function convertir(object $r): array
    {
        $categorie = $r->cours_formation_id ? Categorie::FORMATIONS : Categorie::SOUTIEN;

        $statut = match (true) {
            $r->etat_vendu_annule === 'annule' => Statut::ANNULE,
            $r->etat_vendu_annule === 'vendu' => Statut::VALIDE,
            default => Statut::depuis($r->etat),
        };

        return $this->ligneCommune($r, [
            'categorie' => $categorie,
            'categorie_libelle' => Categorie::libelle($categorie),
            'client' => $r->nom ?: '—',
            'email' => $r->email,
            'telephone' => $r->numero,
            'service' => $r->cours ?: ($r->cours_titre ?: 'Cours'),
            'montant' => self::montantTexte($r->prix),
            'statut' => $statut,
            'statut_brut' => $r->etat . ($r->etat_vendu_annule ? ' / ' . $r->etat_vendu_annule : ''),
            'precisions' => collect([
                $r->mode_de_formation ? 'Mode : ' . $r->mode_de_formation : null,
                $r->duree ? 'Durée : ' . $r->duree : null,
                $r->commune ? 'Commune : ' . $r->commune : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => [
                'eleve' => $r->nom ?: null,
                'niveau' => Categorie::niveau($r->cours ?: $r->cours_titre),
                'programme' => $r->cours ?: $r->cours_titre,
                'lieu' => Categorie::lisible($r->mode_de_formation) ?? $r->commune,
                'jours' => $r->duree ? 'Durée : ' . $r->duree : null,
                'formule' => Categorie::lisible($r->mode_de_formation),
                'session' => $r->duree,
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, match ($statut) {
            Statut::VALIDE => ['etat' => 'vendue', 'etat_vendu_annule' => 'vendu'],
            Statut::ANNULE => ['etat' => 'annulee', 'etat_vendu_annule' => 'annule'],
            default => ['etat' => 'en_attente', 'etat_vendu_annule' => null],
        });
    }

    public function champsModifiables(): array
    {
        return ['nom' => 'Nom', 'email' => 'E-mail', 'numero' => 'Téléphone', 'commune' => 'Commune',
            'cours' => 'Cours', 'mode_de_formation' => 'Mode de formation', 'duree' => 'Durée',
            'prix' => 'Prix', 'commentaire' => 'Commentaire'];
    }
}
