<?php

use App\Http\Controllers\Marketing\Auth\ConnexionController;
use App\Http\Controllers\Marketing\Auth\MotDePasseController;
use App\Http\Controllers\Marketing\CalendrierController;
use App\Http\Controllers\Marketing\CampagneController;
use App\Http\Controllers\Marketing\CampagneEnvoiController;
use App\Http\Controllers\Marketing\ContactController;
use App\Http\Controllers\Marketing\DashboardController;
use App\Http\Controllers\Marketing\EtapeController;
use App\Http\Controllers\Marketing\ImportController;
use App\Http\Controllers\Marketing\ListeController;
use App\Http\Controllers\Marketing\ProfilController;
use App\Http\Controllers\Marketing\SequenceController;
use App\Http\Controllers\Marketing\SettingsController;
use App\Http\Controllers\Marketing\TagController;
use App\Http\Controllers\Marketing\TunnelController;
use App\Http\Controllers\Marketing\EtapeTunnelController;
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
    Route::get('/calendrier', [CalendrierController::class, 'index'])->name('calendrier');
    Route::get('/calendrier/evenements', [CalendrierController::class, 'evenements'])->name('calendrier.evenements');
    Route::post('/logout', [ConnexionController::class, 'destroy'])->name('logout');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Paramètres email
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/programmation', [SettingsController::class, 'programmation'])->name('settings.programmation');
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

    // Campagnes : formulaire en 5 étapes
    Route::prefix('campagnes')->name('campagnes.')->where(['campagne' => '[0-9]+'])->group(function () {
        Route::controller(CampagneController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/compter', 'compter')->name('compter');
            Route::get('/{campagne}/parametres', 'parametres')->name('parametres');
            Route::put('/{campagne}/parametres', 'majParametres')->name('parametres.update');
            Route::get('/{campagne}/contenu', 'contenu')->name('contenu');
            Route::put('/{campagne}/contenu', 'majContenu')->name('contenu.update');
            Route::get('/{campagne}/ciblage', 'ciblage')->name('ciblage');
            Route::put('/{campagne}/ciblage', 'majCiblage')->name('ciblage.update');
            Route::get('/{campagne}/apercu', 'apercu')->name('apercu');
            Route::get('/{campagne}/rendu', 'rendu')->name('rendu');
            Route::get('/{campagne}/envoi', 'envoi')->name('envoi');
            Route::post('/{campagne}/dupliquer', 'dupliquer')->name('dupliquer');
            Route::delete('/{campagne}', 'destroy')->name('destroy');
        });
        Route::controller(CampagneEnvoiController::class)->group(function () {
            Route::get('/{campagne}', 'show')->name('show');
            Route::post('/{campagne}/test', 'test')->middleware('throttle:5,1')->name('test');
            Route::post('/{campagne}/envoi', 'lancer')->name('lancer');
            Route::post('/{campagne}/annuler-programmation', 'annulerProgrammation')->name('annuler');
            Route::post('/{campagne}/envoyer-maintenant', 'envoyerMaintenant')->name('envoyer-maintenant');
            Route::post('/{campagne}/reprogrammer', 'reprogrammer')->name('reprogrammer');
            Route::post('/{campagne}/arreter-recurrence', 'arreterRecurrence')->name('arreter-recurrence');
            Route::post('/{campagne}/annuler', 'annuler')->name('annuler-envoi');
            Route::post('/{campagne}/pause', 'pause')->name('pause');
            Route::post('/{campagne}/reprendre', 'reprendre')->name('reprendre');
            Route::post('/{campagne}/taguer', 'taguer')->name('taguer');
        });
    });

    // Séquences automatiques
    Route::prefix('sequences')->name('sequences.')->where(['sequence' => '[0-9]+', 'etape' => '[0-9]+', 'inscription' => '[0-9]+'])
        ->scopeBindings()
        ->group(function () {
            Route::controller(SequenceController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/creer', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{sequence}', 'show')->name('show');
                Route::put('/{sequence}', 'update')->name('update');
                Route::delete('/{sequence}', 'destroy')->name('destroy');
                Route::post('/{sequence}/activer', 'activer')->name('activer');
                Route::post('/{sequence}/desactiver', 'desactiver')->name('desactiver');
                Route::post('/{sequence}/ordre', 'ordre')->name('ordre');
                Route::get('/{sequence}/statistiques', 'statistiques')->name('statistiques');
                Route::post('/{sequence}/inscriptions/{inscription}/arreter', 'arreterInscription')->name('inscriptions.arreter');
            });
            Route::controller(EtapeController::class)->prefix('/{sequence}/etapes')->name('etapes.')->group(function () {
                Route::get('/creer', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{etape}', 'edit')->name('edit');
                Route::put('/{etape}', 'update')->name('update');
                Route::delete('/{etape}', 'destroy')->name('destroy');
                Route::get('/{etape}/rendu', 'rendu')->name('rendu');
                Route::post('/{etape}/test', 'test')->middleware('throttle:5,1')->name('test');
            });
        });
    // Tunnels de vente
    Route::prefix('tunnels')->name('tunnels.')->where(['tunnel' => '[0-9]+', 'etape' => '[0-9]+'])
        ->scopeBindings()
        ->group(function () {
            Route::controller(TunnelController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/creer', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{tunnel}', 'show')->name('show');
                Route::put('/{tunnel}', 'update')->name('update');
                Route::delete('/{tunnel}', 'destroy')->name('destroy');
                Route::post('/{tunnel}/publier', 'publier')->name('publier');
                Route::post('/{tunnel}/depublier', 'depublier')->name('depublier');
                Route::post('/{tunnel}/dupliquer', 'dupliquer')->name('dupliquer');
            });
            Route::controller(EtapeTunnelController::class)->prefix('/{tunnel}/etapes')->name('etapes.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::get('/{etape}', 'edit')->name('edit');
                Route::put('/{etape}', 'update')->name('update');
                Route::delete('/{etape}', 'destroy')->name('destroy');
                Route::post('/{etape}/modele', 'changerModele')->name('modele');
                Route::post('/{etape}/deplacer', 'deplacer')->name('deplacer');
                Route::get('/{etape}/apercu', 'apercu')->name('apercu');
            });
        });

    Route::post('/contacts/{contact}/sequences',[ContactController::class, 'inscrireSequence'])->whereNumber('contact')->name('contacts.sequences.inscrire');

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
