<?php

use App\Http\Controllers\Marketing\DesinscriptionController;
use App\Http\Controllers\Marketing\SuiviController;
use App\Http\Controllers\Marketing\TunnelPublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Marketing : routes publiques (sans authentification)
|--------------------------------------------------------------------------
|
| Chargé par RouteServiceProvider avec le middleware "web", sans préfixe,
| noms "marketing.public.*". Désinscription, suivi des ouvertures / clics,
| pages de tunnels /p/...
|
*/

// ===== DÉSINSCRIPTION =====
// Le POST est exclu du CSRF (VerifyCsrfToken) pour la désinscription en un clic de Gmail / Outlook.
Route::get('/desinscription/{token}', [DesinscriptionController::class, 'show'])->name('desinscription');
Route::post('/desinscription/{token}', [DesinscriptionController::class, 'confirmer'])
    ->middleware('throttle:20,1')
    ->name('desinscription.confirmer');
Route::post('/desinscription/{token}/reabonnement', [DesinscriptionController::class, 'reabonner'])
    ->middleware('throttle:20,1')
    ->name('desinscription.reabonner');

// ===== TUNNELS DE VENTE =====
Route::prefix('p')->where(['tunnel' => '[a-z0-9-]+', 'etape' => '[a-z0-9-]+'])->group(function () {
    Route::get('/{tunnel}/{etape?}', [TunnelPublicController::class, 'show'])->name('tunnel');
    Route::post('/{tunnel}/{etape}', [TunnelPublicController::class, 'inscrire'])
        ->middleware('throttle:5,1') // anti-spam : 5 envois par minute et par IP
        ->name('tunnel.inscription');
    Route::get('/{tunnel}/{etape}/action', [TunnelPublicController::class, 'action'])->name('tunnel.action');
});

// ===== SUIVI DES E-MAILS (URL signées) =====
Route::get('/t/o/{envoi}', [SuiviController::class, 'ouverture'])->whereNumber('envoi')->name('ouverture');
Route::get('/t/c/{envoi}', [SuiviController::class, 'clic'])->whereNumber('envoi')->name('clic');
