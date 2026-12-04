<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Commandes de bons de formation de l'espace entreprises (pro_commandes). */
class ProCommandes extends Source
{
    public function cle(): string { return 'bons-entreprises'; }
    public function section(): string { return 'entreprises'; }
    public function nom(): string { return 'Commande de bon (entreprise)'; }
    protected function prefixe(): string { return 'ENT-BON'; }
    protected function table(): string { return 'pro_commandes'; }

    protected function requete(): Builder
    {
        return DB::table('pro_commandes')
            ->leftJoin('pro_bons', 'pro_bons.id', '=', 'pro_commandes.bon_id')
            ->select('pro_commandes.*', 'pro_bons.titre as bon_titre', 'pro_bons.code_unique as bon_code');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'client' => $r->email ?: '—',
            'email' => $r->email,
            'telephone' => $r->telephone,
            'service' => 'Bon de formation' . ($r->bon_titre ? ' – ' . $r->bon_titre : ''),
            'montant' => (float) $r->montant,
            'statut' => Statut::depuis($r->statut),
            'statut_brut' => $r->statut,
            'precisions' => $r->bon_code ? 'Code ' . $r->bon_code : null,
            'categorie' => Categorie::BONS_ENTREPRISE,
            'categorie_libelle' => Categorie::libelle(Categorie::BONS_ENTREPRISE),
            'details' => ['code' => $r->bon_code],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, ['statut' => match ($statut) {
            Statut::VALIDE => 'validée',
            Statut::ANNULE => 'rejetée',
            default => 'en attente',
        }]);
    }

    public function champsModifiables(): array
    {
        return ['email' => 'E-mail', 'telephone' => 'Téléphone', 'montant' => 'Montant (FCFA)'];
    }
}
