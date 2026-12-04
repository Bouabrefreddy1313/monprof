<?php

namespace App\Http\Controllers\Admin;

/**
 * « Bons de formation › Vérifier un bon » dans le dashboard unique.
 *
 * Reprend telle quelle la logique de VoucherVerificationController (recherche d'un code,
 * liaison à une formation, liaison directe) : seules la vue et la route de retour changent.
 */
class BonVerificationController extends VoucherVerificationController
{
    protected string $vue = 'admin.bons.verifier';
    protected string $routeRetour = 'admin.bons.verifier';
}
