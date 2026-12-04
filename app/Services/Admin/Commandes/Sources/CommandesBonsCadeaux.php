<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Commandes de bons cadeaux de l'espace particuliers (voucher_orders, ancien /admin/orders).
 * Statuts en base : pending, verified, rejected, validé, utilise.
 */
class CommandesBonsCadeaux extends Source
{
    public function cle(): string { return 'bons-cadeaux'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Commande de bon cadeau'; }
    protected function prefixe(): string { return 'BON'; }
    protected function table(): string { return 'voucher_orders'; }

    protected function requete(): Builder
    {
        return DB::table('voucher_orders')
            ->leftJoin('gift_vouchers', 'gift_vouchers.id', '=', 'voucher_orders.voucher_id')
            ->select('voucher_orders.*', 'gift_vouchers.title as bon_titre');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'categorie' => Categorie::BONS,
            'categorie_libelle' => Categorie::libelle(Categorie::BONS),
            'client' => $r->email ?: '—',
            'email' => $r->email,
            'telephone' => $r->phone,
            'service' => 'Bon cadeau' . ($r->bon_titre ? ' – ' . $r->bon_titre : ''),
            'montant' => (float) $r->amount_paid,
            'statut' => Statut::depuis($r->status),
            'statut_brut' => $r->status,
            'precisions' => collect([
                $r->code ? 'Code ' . $r->code : null,
                $r->is_used ? 'Utilisé' : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => [
                'code' => $r->code,
                'utilise' => $r->is_used ? 'Oui' : 'Non',
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        // Un bon déjà utilisé garde son statut « utilise » s'il est validé.
        $actuel = DB::table('voucher_orders')->where('id', $id)->value('status');
        if ($statut === Statut::VALIDE && $actuel === 'utilise') {
            return;
        }

        $this->maj($id, ['status' => match ($statut) {
            Statut::VALIDE => 'verified',
            Statut::ANNULE => 'rejected',
            default => 'pending',
        }]);
    }

    public function champsModifiables(): array
    {
        return ['email' => 'E-mail', 'phone' => 'Téléphone', 'amount_paid' => 'Montant payé (FCFA)', 'notes' => 'Notes'];
    }
}
