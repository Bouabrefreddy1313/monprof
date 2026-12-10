<?php

use App\Http\Controllers\Marketing\Auth\ConnexionController;
use App\Http\Controllers\Marketing\Auth\MotDePasseController;
use App\Http\Controllers\Marketing\DashboardController;
use App\Http\Controllers\Marketing\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard marketing (/marketing)
|--------------------------------------------------------------------------
|
| Chargé par RouteServiceProvider avec le préfixe /marketing, le middleware "web"
| et les noms "marketing.*". Comptes : table mkt_users, guard "marketing".
|
*/

// ===== CONNEXION / MOT DE PASSE OUBLIÉ =====
Route::middleware('guest:marketing')->group(function () {
    Route::get('/login', [ConnexionController::class, 'create'])->name('login');
    Route::post('/login', [ConnexionController::class, 'store'])->name('login.store');

    Route::get('/mot-de-passe-oublie', [MotDePasseController::class, 'demande'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [MotDePasseController::class, 'envoyerLien'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [MotDePasseController::class, 'formulaire'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [MotDePasseController::class, 'reinitialiser'])->name('password.store');
});

// ===== DASHBOARD =====
Route::middleware('auth:marketing')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [ConnexionController::class, 'destroy'])->name('logout');

    // Paramètres email
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/test', [SettingsController::class, 'test'])
        ->middleware('throttle:5,1')
        ->name('settings.test');
});

// ===== ROUTES PUBLIQUES (sans authentification) =====
// Désinscription, suivi des ouvertures / clics et pages de tunnels /p/... : ajoutés aux étapes suivantes.
