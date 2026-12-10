<?php

use App\Http\Controllers\Marketing\Auth\ConnexionController;
use App\Http\Controllers\Marketing\Auth\MotDePasseController;
use App\Http\Controllers\Marketing\ContactController;
use App\Http\Controllers\Marketing\DashboardController;
use App\Http\Controllers\Marketing\ImportController;
use App\Http\Controllers\Marketing\ListeController;
use App\Http\Controllers\Marketing\SettingsController;
use App\Http\Controllers\Marketing\TagController;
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

    // Import de contacts (avant les routes /contacts/{contact})
    Route::prefix('contacts/import')->name('imports.')->controller(ImportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/modele', 'modele')->name('modele');
        Route::get('/{import}', 'show')->whereNumber('import')->name('show');
        Route::delete('/{import}', 'destroy')->whereNumber('import')->name('destroy');
        Route::get('/{import}/correspondance', 'correspondance')->whereNumber('import')->name('correspondance');
        Route::post('/{import}/correspondance', 'enregistrerCorrespondance')->whereNumber('import')->name('correspondance.store');
        Route::get('/{import}/options', 'options')->whereNumber('import')->name('options');
        Route::post('/{import}/options', 'lancer')->whereNumber('import')->name('lancer');
        Route::get('/{import}/progression', 'progression')->whereNumber('import')->name('progression');
        Route::get('/{import}/rejets', 'rejets')->whereNumber('import')->name('rejets');
    });

    // Contacts
    Route::get('/contacts/export', [ContactController::class, 'export'])->name('contacts.export');
    Route::post('/contacts/actions', [ContactController::class, 'actions'])->name('contacts.actions');
    Route::resource('contacts', ContactController::class)->whereNumber('contact');
    Route::post('/contacts/{contact}/desabonner', [ContactController::class, 'desabonner'])->whereNumber('contact')->name('contacts.desabonner');
    Route::post('/contacts/{contact}/associer', [ContactController::class, 'ajouter'])->whereNumber('contact')->name('contacts.associer');
    Route::delete('/contacts/{contact}/tags/{tag}', [ContactController::class, 'retirerTag'])->whereNumber(['contact', 'tag'])->name('contacts.tags.retirer');
    Route::delete('/contacts/{contact}/listes/{liste}', [ContactController::class, 'retirerListe'])->whereNumber(['contact', 'liste'])->name('contacts.listes.retirer');

    // Tags & listes
    Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
    Route::put('/tags/{tag}', [TagController::class, 'update'])->whereNumber('tag')->name('tags.update');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->whereNumber('tag')->name('tags.destroy');
    Route::post('/listes', [ListeController::class, 'store'])->name('listes.store');
    Route::put('/listes/{liste}', [ListeController::class, 'update'])->whereNumber('liste')->name('listes.update');
    Route::delete('/listes/{liste}', [ListeController::class, 'destroy'])->whereNumber('liste')->name('listes.destroy');
});

// Les routes publiques (désinscription, suivi, tunnels /p/...) sont dans routes/marketing-public.php.
