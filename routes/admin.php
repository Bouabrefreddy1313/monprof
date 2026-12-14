<?php

use App\Http\Controllers\Admin\BonController;
use App\Http\Controllers\Admin\BonVerificationController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\CommandeController;
use App\Http\Controllers\Admin\CompteController;
use App\Http\Controllers\Admin\ConnexionController;
use App\Http\Controllers\Admin\DevisController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LeadsController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\ParametresController;
use App\Http\Controllers\Admin\RessourceController;
use App\Http\Controllers\Admin\StatistiquesController;
use App\Http\Controllers\Admin\SuiviController;
use App\Http\Controllers\Admin\TableauDeBordController;
use App\Http\Controllers\Admin\TarifController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard admin unique (/admin)
|--------------------------------------------------------------------------
| Chargé depuis routes/web.php dans le groupe prefix('admin')->name('admin.').
|
| Sécurité côté serveur (config/roles.php, App\Services\Admin\Equipe) :
|   admin.acces                : connexion obligatoire (admin ou commercial)
|   role:admin,commercial      : GESTION COMMERCIALE (commandes, leads, bons)
|   role:admin                 : GESTION OPÉRATIONNELLE et actions réservées (suppressions, création de bons…)
|   can:<permission>           : permission fine (ex. can:commandes.valider-paiement)
| Un accès refusé affiche une page 403 propre (VerifierRole::refus).
*/

// ===== Connexion =====
Route::get('/login', [ConnexionController::class, 'formulaire'])->name('login');
Route::post('/login', [ConnexionController::class, 'connecter'])->name('login.submit')->middleware('throttle:20,1');
Route::post('/logout', [ConnexionController::class, 'deconnecter'])->name('logout');

Route::middleware('admin.acces')->group(function () {
    // ===== Tableau de bord (admin + commercial, contenu selon le rôle) =====
    Route::get('/', TableauDeBordController::class)->name('accueil');

    /*
    |----------------------------------------------------------------------
    | GESTION COMMERCIALE — admin + commercial
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin,commercial')->group(function () {
        // ===== Commandes – À traiter =====
        Route::get('/commandes', [CommandeController::class, 'index'])->name('commandes.index');
        Route::get('/commandes/export', [CommandeController::class, 'exporter'])->name('commandes.export')->middleware('can:commandes.exporter');
        Route::post('/commandes/masse', [CommandeController::class, 'masse'])->name('commandes.masse'); // droits vérifiés selon l'action
        Route::get('/commandes/{source}/{id}', [CommandeController::class, 'show'])->name('commandes.show')->whereNumber('id');
        Route::patch('/commandes/{source}/{id}/statut', [CommandeController::class, 'statut'])->name('commandes.statut')
            ->whereNumber('id')->middleware('can:commandes.valider-paiement');
        Route::patch('/commandes/{source}/{id}/traitement', [CommandeController::class, 'traitement'])->name('commandes.traitement')
            ->whereNumber('id')->middleware('can:commandes.traiter');
        Route::middleware('role:admin')->group(function () {
            Route::get('/commandes/{source}/{id}/modifier', [CommandeController::class, 'edit'])->name('commandes.edit')->whereNumber('id');
            Route::put('/commandes/{source}/{id}', [CommandeController::class, 'update'])->name('commandes.update')->whereNumber('id');
            Route::delete('/commandes/{source}/{id}', [CommandeController::class, 'destroy'])->name('commandes.destroy')->whereNumber('id');
        });

        // ===== Nouveaux leads – À relancer =====
        $sources = ['diagnostic', 'rappels', 'prestations', 'newsletter'];
        Route::get('/leads', [LeadsController::class, 'index'])->name('prospects.index');
        Route::get('/leads/export', [LeadsController::class, 'exporter'])->name('prospects.export');
        Route::get('/leads/recherche-cours', [LeadController::class, 'rechercherCours'])->name('leads.cours');
        Route::get('/leads/{id}', fn (int $id) => redirect()->route('admin.prospects.show', ['diagnostic', $id]))->whereNumber('id'); // anciens liens
        Route::prefix('leads/{source}/{id}')->name('prospects.')->whereIn('source', $sources)->whereNumber('id')->group(function () {
            Route::get('/', [LeadsController::class, 'show'])->name('show');
            Route::patch('/statut', [LeadsController::class, 'statut'])->name('statut')->middleware('can:leads.gerer');
            Route::post('/notes', [LeadsController::class, 'noter'])->name('notes')->middleware('can:leads.gerer');
            Route::post('/relance-email', [LeadsController::class, 'relancerEmail'])->name('relance-email')->middleware(['can:leads.relancer', 'throttle:30,1']);
            Route::post('/relance-telephone', [LeadsController::class, 'relancerTelephone'])->name('relance-telephone')->middleware('can:leads.relancer');
            Route::post('/convertir', [LeadsController::class, 'convertir'])->name('convertir')->middleware('can:leads.convertir');
        });
        // Actions propres aux leads du diagnostic (assignation, cours recommandé)
        Route::post('/leads/{id}/assign', [LeadController::class, 'assign'])->name('leads.assign')->whereNumber('id')->middleware('can:leads.gerer');
        Route::post('/leads/{id}/change-course', [LeadController::class, 'changeCourse'])->name('leads.change-course')->whereNumber('id')->middleware('can:leads.gerer');

        // ===== Bons : consultation et « marquer comme utilisé » =====
        Route::get('/bons', [BonController::class, 'index'])->name('bons.index');
        Route::middleware('can:bons.marquer-utilise')->group(function () {
            Route::get('/bons/utilisations/ajouter', [BonController::class, 'createUtilisation'])->name('bons.utilisations.create');
            Route::post('/bons/utilisations', [BonController::class, 'storeUtilisation'])->name('bons.utilisations.store');
            Route::get('/bons/verifier', [BonVerificationController::class, 'index'])->name('bons.verifier');
            Route::post('/bons/verifier/rechercher', [BonVerificationController::class, 'search'])->name('bons.rechercher');
            Route::post('/bons/verifier/lier-direct', [BonVerificationController::class, 'directLink'])->name('bons.lier_direct');
            Route::post('/bons/verifier/{order}/lier', [BonVerificationController::class, 'linkFormation'])->name('bons.lier');
        });
        // Créer, modifier, supprimer un bon : administrateurs
        Route::middleware('role:admin')->group(function () {
            Route::delete('/bons/utilisations/{id}', [BonController::class, 'destroyUtilisation'])->name('bons.utilisations.destroy')->whereNumber('id');
            Route::get('/bons/{type}/ajouter', [BonController::class, 'create'])->name('bons.create')->whereIn('type', ['entreprises', 'cadeaux']);
            Route::post('/bons/{type}', [BonController::class, 'store'])->name('bons.store')->whereIn('type', ['entreprises', 'cadeaux']);
            Route::get('/bons/{type}/{id}/modifier', [BonController::class, 'edit'])->name('bons.edit')->whereIn('type', ['entreprises', 'cadeaux'])->whereNumber('id');
            Route::put('/bons/{type}/{id}', [BonController::class, 'update'])->name('bons.update')->whereIn('type', ['entreprises', 'cadeaux'])->whereNumber('id');
            Route::delete('/bons/{type}/{id}', [BonController::class, 'destroy'])->name('bons.destroy')->whereIn('type', ['entreprises', 'cadeaux'])->whereNumber('id');
        });

        // ===== Tables gérées par le moteur générique =====
        // Commercial : seulement les tables marquées « commercial » dans le Registre (ex. demandes de rappel),
        // sans suppression. Vérifié dans RessourceController.
        Route::prefix('gestion/{ressource}')->name('ressources.')->group(function () {
            Route::get('/', [RessourceController::class, 'index'])->name('index');
            Route::get('/export', [RessourceController::class, 'exporter'])->name('export');
            Route::get('/options/{champ}', [RessourceController::class, 'options'])->name('options');
            Route::get('/ajouter', [RessourceController::class, 'create'])->name('create');
            Route::post('/', [RessourceController::class, 'store'])->name('store');
            Route::get('/{id}', [RessourceController::class, 'show'])->name('show')->whereNumber('id');
            Route::get('/{id}/modifier', [RessourceController::class, 'edit'])->name('edit')->whereNumber('id');
            Route::put('/{id}', [RessourceController::class, 'update'])->name('update')->whereNumber('id');
            Route::delete('/{id}', [RessourceController::class, 'destroy'])->name('destroy')->whereNumber('id');
        });
    });

    /*
    |----------------------------------------------------------------------
    | GESTION OPÉRATIONNELLE — administrateurs uniquement
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        // ===== Soutien scolaire / Petits Bilingues / Activités : tarifs affichés sur le site =====
        Route::prefix('tarifs/{rubrique}')->name('tarifs.')->whereIn('rubrique', ['soutien', 'bilingues', 'activites'])->group(function () {
            Route::get('/', [TarifController::class, 'index'])->name('index');
            Route::get('/ajouter', [TarifController::class, 'create'])->name('create');
            Route::post('/', [TarifController::class, 'store'])->name('store');
            Route::get('/{offre}/modifier', [TarifController::class, 'edit'])->name('edit');
            Route::put('/{offre}', [TarifController::class, 'update'])->name('update');
            Route::patch('/{offre}/visibilite', [TarifController::class, 'visibilite'])->name('visibilite');
            Route::delete('/{offre}', [TarifController::class, 'destroy'])->name('destroy');
        });

        // ===== Formations › Entreprises : demandes de devis =====
        Route::get('/devis', [DevisController::class, 'index'])->name('devis.index');
        Route::get('/devis/export', [DevisController::class, 'exporter'])->name('devis.export');
        Route::get('/devis/recherche-cours', [DevisController::class, 'rechercherCours'])->name('devis.cours');
        Route::get('/devis/{type}/ajouter', [DevisController::class, 'create'])->name('devis.create');
        Route::post('/devis/{type}', [DevisController::class, 'store'])->name('devis.store');
        Route::get('/devis/{type}/{id}', [DevisController::class, 'show'])->name('devis.show')->whereNumber('id');
        Route::get('/devis/{type}/{id}/modifier', [DevisController::class, 'edit'])->name('devis.edit')->whereNumber('id');
        Route::put('/devis/{type}/{id}', [DevisController::class, 'update'])->name('devis.update')->whereNumber('id');
        Route::post('/devis/{type}/{id}/accepter', [DevisController::class, 'accepter'])->name('devis.accepter')->whereNumber('id');
        Route::patch('/devis/{type}/{id}/statut', [DevisController::class, 'statut'])->name('devis.statut')->whereNumber('id');
        Route::delete('/devis/{type}/{id}', [DevisController::class, 'destroy'])->name('devis.destroy')->whereNumber('id');

        // ===== Leads : campagnes et notifications =====
        Route::get('/newsletter/campagne', [NewsletterController::class, 'campaignForm'])->name('newsletter.campagne');
        Route::post('/newsletter/campagne', [NewsletterController::class, 'sendCampaign'])->name('newsletter.envoyer');
        Route::post('/notifications/{id}/lue', function (int $id) {
            \Illuminate\Support\Facades\DB::table('notifications')->where('id', $id)->update(['read_at' => now()]);

            return back()->with('succes', 'Notification marquée comme lue.');
        })->name('notifications.lue')->whereNumber('id');
        Route::post('/notifications/tout-lu', function () {
            \Illuminate\Support\Facades\DB::table('notifications')->whereNull('read_at')->update(['read_at' => now()]);

            return back()->with('succes', 'Toutes les notifications sont marquées comme lues.');
        })->name('notifications.toutlu');

        // ===== Soutien scolaire / Activités : suivi (sans paiement) =====
        Route::post('/inscriptions/{id}/contacte', [SuiviController::class, 'contacte'])->name('inscriptions.contacte')->whereNumber('id');
        Route::get('/activites/presences', [SuiviController::class, 'presences'])->name('activites.presences');
        Route::post('/activites/presences', [SuiviController::class, 'enregistrerPresences'])->name('activites.presences.store');

        // ===== Avis : publier / masquer =====
        Route::post('/avis/{id}/publication/{etat}', [SuiviController::class, 'publicationAvis'])->name('avis.publication')
            ->whereNumber('id')->whereIn('etat', ['0', '1']);

        // ===== Clients et utilisateurs (jamais d'identifiant ni de mot de passe affiché) =====
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/ajouter', [ClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::prefix('clients/{espace}/{id}')->name('clients.')->whereIn('espace', ['particuliers', 'entreprises'])->whereNumber('id')->group(function () {
            Route::get('/', [ClientController::class, 'show'])->name('show');
            Route::get('/modifier', [ClientController::class, 'edit'])->name('edit');
            Route::put('/', [ClientController::class, 'update'])->name('update');
            Route::post('/reinitialiser-mot-de-passe', [ClientController::class, 'reinitialiser'])->name('reinitialiser')->middleware('throttle:10,1');
            Route::delete('/', [ClientController::class, 'destroy'])->name('destroy');
        });

        // ===== Statistiques et paramètres =====
        Route::get('/statistiques', StatistiquesController::class)->name('statistiques');
        Route::get('/parametres/site', [ParametresController::class, 'site'])->name('parametres.site');
        Route::post('/parametres/site', [ParametresController::class, 'enregistrerSite'])->name('parametres.site.store');
        Route::get('/parametres/diagnostic', [ParametresController::class, 'diagnostic'])->name('parametres.diagnostic');
        Route::get('/parametres/liens', [ParametresController::class, 'liens'])->name('parametres.liens');

        // ===== Paramètres › Comptes du dashboard =====
        Route::get('/parametres/comptes', [CompteController::class, 'index'])->name('comptes.index');
        Route::get('/parametres/comptes/ajouter', [CompteController::class, 'create'])->name('comptes.create');
        Route::post('/parametres/comptes', [CompteController::class, 'store'])->name('comptes.store');
        Route::prefix('parametres/comptes/{table}/{id}')->name('comptes.')->whereIn('table', ['admins', 'super_admins'])->whereNumber('id')->group(function () {
            Route::get('/modifier', [CompteController::class, 'edit'])->name('edit');
            Route::put('/', [CompteController::class, 'update'])->name('update');
            Route::patch('/activation', [CompteController::class, 'activation'])->name('activation');
            Route::post('/reinitialiser-mot-de-passe', [CompteController::class, 'reinitialiser'])->name('reinitialiser')->middleware('throttle:10,1');
        });
    });
});
