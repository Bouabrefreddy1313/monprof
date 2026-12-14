<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Anciennes pages admin des deux espaces -> dashboard unique /admin
|--------------------------------------------------------------------------
| Chargé APRÈS les groupes particuliers/entreprises dans routes/web.php : chaque route ci-dessous
| remplace l'ancienne route de même adresse (et garde son nom, pour que les anciens liens
| route('...') fonctionnent encore) par une redirection permanente (301).
|
| La seconde partie protège les anciennes actions d'écriture (POST/PUT/PATCH/DELETE) des anciens
| dashboards, qui étaient pour beaucoup accessibles sans connexion : elles exigent désormais une
| connexion admin, en attendant leur suppression.
*/

$redirections = [
    // ancienne adresse => [nom de l'ancienne route (ou null), nouvelle adresse (avec {paramètres})]

    // ---------- Espace particuliers ----------
    'particuliers/admin/dashboard' => ['particuliers.admin.dashboard', '/admin'],
    'particuliers/superadmin/dashboard' => ['particuliers.superadmin.dashboard', '/admin'],
    'particuliers/admin/login' => ['particuliers.admin.login.form', '/admin/login'],
    'particuliers/superadmin/login' => ['particuliers.superadmin.login.form', '/admin/login'],
    'particuliers/admin/register' => ['particuliers.admin.register.form', '/admin/parametres/comptes/ajouter'],
    'particuliers/superadmin/register' => ['particuliers.superadmin.register.form', '/admin/gestion/super-admins/ajouter'],
    'particuliers/admin/leads' => ['particuliers.admin.leads.index', '/admin/leads'],
    'particuliers/admin/leads/export' => ['particuliers.admin.leads.export', '/admin/leads/export'],
    'particuliers/admin/leads/{id}' => ['particuliers.admin.leads.show', '/admin/leads/{id}'],
    'particuliers/admin/notifications' => ['particuliers.admin.notifications.index', '/admin/gestion/notifications'],
    'particuliers/superadmin/notifications' => ['particuliers.superadmin.notifications.index', '/admin/gestion/notifications'],
    'particuliers/admin/videos' => ['particuliers.admin.videos.index', '/admin/gestion/videos'],
    'particuliers/admin/videos/create' => ['particuliers.admin.videos.create', '/admin/gestion/videos/ajouter'],
    'particuliers/admin/videos/{video}/edit' => ['particuliers.admin.videos.edit', '/admin/gestion/videos/{video}/modifier'],
    'particuliers/admin/payement-configuration' => ['particuliers.payements.configuration', '/admin/gestion/paiement'],
    'particuliers/admin/subscribers' => ['particuliers.admin.subscribers.index', '/admin/gestion/newsletter'],
    'particuliers/admin/subscribers/campaign' => ['particuliers.admin.subscribers.campaign', '/admin/newsletter/campagne'],
    'particuliers/admin/inscriptions' => ['particuliers.admin.inscriptions.index', '/admin/commandes?section=particuliers'],
    'particuliers/admin/inscriptions/{inscription}' => ['particuliers.admin.inscriptions.show', '/admin/commandes/inscriptions/{inscription}'],
    'particuliers/admin/orders' => ['particuliers.admin.orders.index', '/admin/bons?onglet=commandes'],
    'particuliers/admin/bons/verifier' => ['particuliers.admin.bons.verifier', '/admin/bons/verifier'],
    'particuliers/bons' => ['particuliers.vouchers.index', '/admin/bons?onglet=cadeaux'],
    'particuliers/bons/create' => ['particuliers.vouchers.create', '/admin/bons/cadeaux/ajouter'],
    'particuliers/bons/{voucher}/edit' => ['particuliers.vouchers.edit', '/admin/bons/cadeaux/{voucher}/modifier'],
    'particuliers/voircontact' => ['particuliers.voircontact.consulter', '/admin/commandes?section=particuliers'],
    'particuliers/voircours' => ['particuliers.orders.sho', '/admin/commandes?section=particuliers&categorie=soutien'],
    'particuliers/voirsoutien' => ['particuliers.voirsoutien', '/admin/gestion/demandes-soutien'],
    'particuliers/liste' => ['particuliers.liste', '/admin/gestion/formations'],
    'particuliers/formcreate' => [null, '/admin/gestion/formations/ajouter'],
    'particuliers/souscreate' => [null, '/admin/gestion/sous-formations/ajouter'],
    'particuliers/create' => [null, '/admin/gestion/cours/ajouter'],
    'particuliers/formations/{id}/edit' => ['particuliers.formations.edit', '/admin/gestion/formations/{id}/modifier'],
    'particuliers/sous_formations/{id}/edit' => ['particuliers.sous-formations.edit', '/admin/gestion/sous-formations/{id}/modifier'],
    'particuliers/cours/{id}/edit' => ['particuliers.cours.edit', '/admin/gestion/cours/{id}/modifier'],
    'particuliers/cours' => ['particuliers.cours.index', '/admin/gestion/cours'],
    'particuliers/matieres/create' => ['particuliers.matieres.create', '/admin/gestion/matieres/ajouter'],
    'particuliers/lecons/create' => ['particuliers.lecons.create', '/admin/gestion/lecons/ajouter'],
    'particuliers/payments/index' => [null, '/admin/commandes?section=particuliers&categorie=formations'],
    'particuliers/rappels' => ['particuliers.rappels.index', '/admin/gestion/rappels'],

    // ---------- Espace entreprises ----------
    'entreprises/dashboard' => ['entreprises.dashboard', '/admin'],
    'entreprises/commercial/dashboard' => ['entreprises.commercial.dashboard', '/admin'],
    'entreprises/commercial/login' => ['entreprises.commercial.login', '/admin/login'],
    'entreprises/commercial/register' => ['entreprises.commercial.register', '/admin/login'],
    'entreprises/admin/bons' => ['entreprises.admin.bons.index', '/admin/bons?onglet=entreprises'],
    'entreprises/admin/bons/create' => ['entreprises.admin.bons.create', '/admin/bons/entreprises/ajouter'],
    'entreprises/admin/commandes' => ['entreprises.admin.commandes.index', '/admin/bons?onglet=commandes'],
    'entreprises/commandes' => ['entreprises.commandes.index', '/admin/bons?onglet=commandes'],
    'entreprises/admin/utilisation' => ['entreprises.admin.utilisation.index', '/admin/bons?onglet=utilisations'],
    'entreprises/admin/utilisation/create' => ['entreprises.admin.utilisation.create', '/admin/bons/utilisations/ajouter'],
    'entreprises/admin/demandes-devis' => ['entreprises.admin.demandes.voir', '/admin/devis?type=devis'],
    'entreprises/demandes-formations' => ['entreprises.admin.demandes.index', '/admin/devis?type=sur-mesure'],
    'entreprises/admin/formations' => ['entreprises.admin.formations.index', '/admin/gestion/pro-formations'],
    'entreprises/admin/formations/{id}/edit' => ['entreprises.admin.formations.edit', '/admin/gestion/pro-formations/{id}/modifier'],
    'entreprises/admin/sous-formations' => ['entreprises.admin.sousformations.index', '/admin/gestion/pro-sous-formations'],
    'entreprises/admin/sous-formations/{id}/edit' => ['entreprises.admin.sousformations.edit', '/admin/gestion/pro-sous-formations/{id}/modifier'],
    'entreprises/admin/cours' => ['entreprises.admin.cours.index', '/admin/gestion/pro-cours'],
    'entreprises/admin/cours/{id}/edit' => ['entreprises.admin.cours.edit', '/admin/gestion/pro-cours/{id}/modifier'],
    'entreprises/admin/telechargements' => ['entreprises.admin.telechargements.index', '/admin/gestion/telechargements'],
    'entreprises/formations/create' => ['entreprises.formations.create', '/admin/gestion/pro-formations/ajouter'],
    'entreprises/formations/{formation}/edit' => ['entreprises.formations.edit', '/admin/gestion/pro-formations/{formation}/modifier'],
    'entreprises/sous_formations/create' => ['entreprises.sous_formations.create', '/admin/gestion/pro-sous-formations/ajouter'],
    'entreprises/sous_formations/{sous_formation}/edit' => ['entreprises.sous_formations.edit', '/admin/gestion/pro-sous-formations/{sous_formation}/modifier'],
    'entreprises/cours/create' => ['entreprises.cours.create', '/admin/gestion/pro-cours/ajouter'],
    'entreprises/cours/{cour}/edit' => ['entreprises.cours.edit', '/admin/gestion/pro-cours/{cour}/modifier'],
    'entreprises/domaines/create' => ['entreprises.domaines.create', '/admin/gestion/pro-domaines/ajouter'],
    'entreprises/domaines/{domaine}/edit' => ['entreprises.domaines.edit', '/admin/gestion/pro-domaines/{domaine}/modifier'],
    'entreprises/catalogues/create' => ['entreprises.catalogues.create', '/admin/gestion/pro-catalogues/ajouter'],
    'entreprises/catalogues/{catalogue}/edit' => ['entreprises.catalogues.edit', '/admin/gestion/pro-catalogues/{catalogue}/modifier'],
    'entreprises/formateurs' => ['entreprises.formateurs.index', '/admin/gestion/pro-formateurs'],
    'entreprises/formateurs/create' => ['entreprises.formateurs.create', '/admin/gestion/pro-formateurs/ajouter'],
    'entreprises/formateurs/{id}/edit' => ['entreprises.formateurs.edit', '/admin/gestion/pro-formateurs/{id}/modifier'],
];

foreach ($redirections as $ancienne => [$nom, $nouvelle]) {
    $route = Route::get($ancienne, function (...$parametres) use ($nouvelle) {
        $cible = preg_replace_callback('/\{\w+\}/', function () use (&$parametres) {
            return rawurlencode((string) array_shift($parametres));
        }, $nouvelle);

        return redirect($cible, 301);
    });
    if ($nom) {
        $route->name($nom);
    }
}

/*
| Anciennes actions d'écriture des dashboards (méthode => adresses) : connexion admin obligatoire.
| Les formulaires publics (contact, inscription, commande, devis, avis...) ne sont PAS concernés.
*/
$ecrituresAnciennes = [
    'POST' => [
        'particuliers/admin/register', 'particuliers/superadmin/register', 'entreprises/commercial/register',
        'particuliers/admin/orders/{order}/reject', 'particuliers/admin/orders/{order}/validate',
        'particuliers/admin/bons/verifier/rechercher', 'particuliers/admin/bons/verifier/lier-direct', 'particuliers/admin/bons/verifier/{order}/lier',
        'particuliers/bons', 'particuliers/contact/{id}/annuler', 'particuliers/contact/{id}/terminer',
        'particuliers/contacts/{id}/annuler', 'particuliers/contacts/{id}/commentaire', 'particuliers/contacts/{id}/confirmer', 'particuliers/contacts/{id}/vendre',
        'particuliers/cours', 'particuliers/cours/{id}', 'particuliers/formations', 'particuliers/sous_formations',
        'particuliers/lecons', 'particuliers/matieres', 'particuliers/order/{id}/annuler', 'particuliers/order/{id}/terminer',
        'particuliers/orders/{id}/commentaire', 'particuliers/reponse/{id}/commenter',
        'entreprises/admin/bons', 'entreprises/admin/commandes/reject/{commande}', 'entreprises/admin/commandes/validate/{commande}',
        'entreprises/admin/utilisation', 'entreprises/catalogues', 'entreprises/commandes/reject/{commande}', 'entreprises/commandes/validate/{commande}',
        'entreprises/cours', 'entreprises/domaines', 'entreprises/formateurs', 'entreprises/formations', 'entreprises/sous_formations',
    ],
    'PUT' => [
        'particuliers/bons/{voucher}', 'particuliers/formations/{id}', 'particuliers/sous-formations/{id}',
        'particuliers/orders/{id}/marquer-annule', 'particuliers/orders/{id}/marquer-vendu',
        'particuliers/reponse/{id}/annuler', 'particuliers/reponse/{id}/vendu', 'particuliers/reponses/{id}/terminer',
        'entreprises/admin/cours/{id}', 'entreprises/admin/formations/{id}', 'entreprises/admin/sous-formations/{id}',
        'entreprises/catalogues/{catalogue}', 'entreprises/cours/{cour}', 'entreprises/domaines/{domaine}', 'entreprises/formateurs/{id}',
        'entreprises/formations/{formation}', 'entreprises/sous_formations/{sous_formation}',
    ],
    'PATCH' => [
        'particuliers/admin/inscriptions/{inscription}/annuler', 'particuliers/admin/inscriptions/{inscription}/confirme',
        'particuliers/admin/inscriptions/{inscription}/contacte', 'particuliers/admin/inscriptions/{inscription}/notes',
    ],
    'DELETE' => [
        'particuliers/admin/inscriptions/{inscription}', 'particuliers/bons/{id}', 'particuliers/contacts/{id}', 'particuliers/cours/{id}',
        'particuliers/formations/{id}', 'particuliers/sous_formations/{id}', 'particuliers/orders/{id}', 'particuliers/payments/{id}',
        'particuliers/reponse/{id}/supprimer',
        'entreprises/admin/bons/{bon}', 'entreprises/admin/cours/{id}', 'entreprises/admin/formations/{id}', 'entreprises/admin/sous-formations/{id}',
        'entreprises/catalogues/{catalogue}', 'entreprises/cours/{cour}', 'entreprises/domaines/{domaine}', 'entreprises/formateurs/{id}',
        'entreprises/formations/{formation}', 'entreprises/sous_formations/{sous_formation}',
    ],
];

$creationComptes = ['particuliers/admin/register', 'particuliers/superadmin/register', 'entreprises/commercial/register'];

foreach (Route::getRoutes()->getRoutes() as $route) {
    foreach ($ecrituresAnciennes as $methode => $adresses) {
        if (in_array($methode, $route->methods(), true) && in_array($route->uri(), $adresses, true)) {
            // Créer un compte admin ou commercial : super-administrateurs uniquement
            $route->middleware(in_array($route->uri(), $creationComptes, true) ? 'admin.acces:superadmin' : 'admin.acces:admin');
        }
    }
}

/*
| La table admins contient aussi des commerciaux (colonne role, config/roles.php) : les anciennes routes
| protégées par auth:admin restent réservées aux administrateurs.
*/
foreach (Route::getRoutes()->getRoutes() as $route) {
    if (in_array('auth:admin', (array) $route->middleware(), true) && ! str_starts_with($route->uri(), 'admin')) {
        $route->middleware('role:admin');
    }
}
