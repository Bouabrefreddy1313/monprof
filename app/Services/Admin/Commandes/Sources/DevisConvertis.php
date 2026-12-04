<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Demandes de devis entreprises converties en commande (pro_demande_devis, statut = convertie).
 * La conversion se fait depuis la rubrique « Demandes de devis ».
 */
class DevisConvertis extends Source
{
    public function cle(): string { return 'devis'; }
    public function section(): string { return 'entreprises'; }
    public function nom(): string { return 'Devis converti'; }
    protected function prefixe(): string { return 'ENT-DEV'; }
    protected function table(): string { return 'pro_demande_devis'; }

    protected function requete(): Builder
    {
        return DB::table('pro_demande_devis')
            ->leftJoin('pro_cours', 'pro_cours.id', '=', 'pro_demande_devis.cours_id')
            ->where('pro_demande_devis.statut', 'convertie')
            ->select('pro_demande_devis.*', 'pro_cours.titre as cours_titre', 'pro_cours.NOMBRE_DE_PARTICIPANTS as cours_participants');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'client' => self::nomComplet($r->prenom, $r->nom),
            'email' => $r->email,
            'telephone' => $r->numero,
            'service' => $r->cours_titre ?: 'Formation (devis)',
            'montant' => (float) $r->montant,
            'statut' => Statut::depuis($r->statut_paiement),
            'statut_brut' => $r->statut_paiement,
            'date' => $r->converti_le ? \Illuminate\Support\Carbon::parse($r->converti_le) : \Illuminate\Support\Carbon::parse($r->created_at),
            'participants' => $r->cours_participants ?: null,
            'precisions' => $r->ville ? 'Ville : ' . $r->ville : null,
            'categorie' => Categorie::DEVIS,
            'categorie_libelle' => Categorie::libelle(Categorie::DEVIS),
            'details' => ['ville' => $r->ville, 'participants' => $r->cours_participants],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, ['statut_paiement' => $statut]);
    }

    public function champsModifiables(): array
    {
        return ['nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'E-mail', 'numero' => 'Téléphone',
            'ville' => 'Ville', 'montant' => 'Montant (FCFA)', 'notes_admin' => 'Notes internes'];
    }
}
