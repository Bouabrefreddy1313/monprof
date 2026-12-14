<?php

namespace App\Http\Controllers\Admin;

use App\Models\VoucherOrder;
use App\Services\Admin\Journal;
use Illuminate\Http\Request;

/**
 * « Bons › Vérifier un bon » dans le dashboard unique.
 *
 * Reprend telle quelle la logique de VoucherVerificationController (recherche d'un code,
 * liaison à une formation, liaison directe) : seules la vue et la route de retour changent.
 * Ajout : « bon marqué comme utilisé » est inscrit dans le journal (qui, quand).
 */
class BonVerificationController extends VoucherVerificationController
{
    protected string $vue = 'admin.bons.verifier';
    protected string $routeRetour = 'admin.bons.verifier';

    public function linkFormation(Request $request, VoucherOrder $order)
    {
        $dejaUtilise = (bool) $order->is_used;
        $reponse = parent::linkFormation($request, $order);

        if (! $dejaUtilise && $order->fresh()?->is_used) {
            Journal::noter('bon.utilise', 'bon', 'voucher_orders:' . $order->id, 'Bon ' . $order->code . ' marqué comme utilisé');
        }

        return $reponse;
    }
}
