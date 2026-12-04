<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Paiements CinetPay des formations en ligne (payments, ancien /payments/index).
 * Statuts en base : ACCEPTED, en_attente, REFUSED...
 */
class PaiementsEnLigne extends Source
{
    public function cle(): string { return 'paiements-en-ligne'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Paiement de formation en ligne'; }
    protected function prefixe(): string { return 'PAY'; }
    protected function table(): string { return 'payments'; }

    protected function requete(): Builder
    {
        return DB::table('payments')
            ->leftJoin('users', 'users.id', '=', 'payments.user_id')
            ->select('payments.*', 'users.name as user_nom', 'users.email as user_email');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'categorie' => Categorie::FORMATIONS,
            'categorie_libelle' => Categorie::libelle(Categorie::FORMATIONS),
            'client' => $r->customer_name ? self::nomComplet($r->customer_name, $r->customer_surname) : ($r->user_nom ?: '—'),
            'email' => $r->customer_email ?: $r->user_email,
            'telephone' => $r->customer_phone_number,
            'service' => $r->description ?: 'Formation en ligne',
            'montant' => (float) $r->amount,
            'statut' => Statut::depuis($r->status),
            'statut_brut' => $r->status,
            'precisions' => $r->transaction_id ? 'Transaction ' . $r->transaction_id : null,
            'details' => [
                'formule' => 'Paiement en ligne',
                'paye' => $r->status === 'ACCEPTED' ? 'Tout' : 'Rien',
                'session' => $r->transaction_id ? 'Transaction ' . $r->transaction_id : null,
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $this->maj($id, ['status' => match ($statut) {
            Statut::VALIDE => 'ACCEPTED',
            Statut::ANNULE => 'REFUSED',
            default => 'en_attente',
        }]);
    }

    public function champsModifiables(): array
    {
        return ['customer_name' => 'Nom', 'customer_surname' => 'Prénom', 'customer_email' => 'E-mail',
            'customer_phone_number' => 'Téléphone', 'description' => 'Description', 'amount' => 'Montant (FCFA)'];
    }
}
