<?php

use App\Http\Controllers\Marketing\DesinscriptionController;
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
