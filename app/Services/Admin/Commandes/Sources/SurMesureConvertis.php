<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Demandes de formation sur-mesure converties en commande (pro_formation_clients, statut = convertie).
 * La conversion se fait depuis la rubrique « Demandes de devis ».
 */
class SurMesureConvertis extends Source
{
    public function cle(): string { return 'sur-mesure'; }
    public function section(): string { return 'entreprises'; }
    public function nom(): string { return 'Formation sur-mesure'; }
    protected function prefixe(): string { return 'ENT-SUR'; }
    protected function table(): string { return 'pro_formation_clients'; }

    protected function requete(): Builder
    {
        return DB::table('pro_formation_clients')->where('statut', 'convertie')->select('pro_formation_clients.*');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'client' => self::nomComplet($r->civilite, $r->prenom, $r->nom),
            'entreprise' => $r->entreprise,
            'email' => $r->email,
            'telephone' => $r->telephone,
            'service' => $r->titre ?: 'Formation sur-mesure',
            'montant' => (float) $r->montant,
            'statut' => Statut::depuis($r->statut_paiement),
            'statut_brut' => $r->statut_paiement,
            'date' => $r->converti_le ? \Illuminate\Support\Carbon::parse($r->converti_le) : \Illuminate\Support\Carbon::parse($r->created_at),
            'participants' => $r->nombre_personnes,
            'precisions' => $r->periode ? 'Période : ' . $r->periode : null,
            'categorie' => Categorie::SUR_MESURE,
            'categorie_libelle' => Categorie::libelle(Categorie::SUR_MESURE),
            'details' => ['participants' => $r->nombre_personnes, 'periode' => $r->periode],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, ['statut_paiement' => $statut]);
    }

    public function champsModifiables(): array
    {
        return ['entreprise' => 'Entreprise', 'nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'E-mail',
            'telephone' => 'Téléphone', 'titre' => 'Formation', 'nombre_personnes' => 'Participants',
            'periode' => 'Période', 'montant' => 'Montant (FCFA)', 'notes_admin' => 'Notes internes'];
    }
}
