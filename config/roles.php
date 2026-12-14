<?php

/*
|--------------------------------------------------------------------------
| Rôles et permissions du dashboard /admin
|--------------------------------------------------------------------------
| Un rôle = un libellé + une liste de permissions. « * » donne toutes les permissions.
| Pour ajouter un rôle plus tard (ex. « comptable ») : l'ajouter ici avec ses permissions,
| il apparaît alors dans Paramètres › Comptes du dashboard.
|
| Chaque permission devient une Gate Laravel (AuthServiceProvider) :
|   Blade      : @can('commandes.supprimer') … @endcan     ou     @role('admin') … @endrole
|   Contrôleur : $this->authorize('bons.gerer');
|   Routes     : ->middleware('role:admin')  ou  ->middleware('can:leads.relancer')
*/

return [
    'roles' => [
        'admin' => [
            'libelle' => 'Administrateur',
            'description' => 'Voit et fait tout.',
            'permissions' => ['*'],
        ],
        'commercial' => [
            'libelle' => 'Commercial',
            'description' => 'Espace commercial : commandes, leads et bons.',
            'permissions' => [
                'tableau-de-bord.voir',
                // Commandes – À traiter
                'commandes.voir', 'commandes.exporter', 'commandes.traiter', 'commandes.valider-paiement',
                // Nouveaux leads – À relancer
                'leads.voir', 'leads.gerer', 'leads.relancer', 'leads.convertir',
                // Bons
                'bons.voir', 'bons.marquer-utilise',
            ],
        ],
    ],

    /* Liste de toutes les permissions (libellés affichés dans la documentation et les tests). */
    'permissions' => [
        'tableau-de-bord.voir' => 'Voir le tableau de bord',
        'commandes.voir' => 'Voir, rechercher et filtrer les commandes',
        'commandes.exporter' => 'Exporter les commandes',
        'commandes.traiter' => 'Changer le statut de traitement (en cours, contacté…)',
        'commandes.valider-paiement' => 'Valider / mettre en attente / annuler un paiement',
        'commandes.modifier' => 'Modifier le détail d’une commande (montant, coordonnées)',
        'commandes.supprimer' => 'Supprimer une commande',
        'leads.voir' => 'Voir les leads',
        'leads.gerer' => 'Ajouter, modifier, noter un lead et changer son statut',
        'leads.relancer' => 'Relancer un lead (SMS, WhatsApp, e-mail)',
        'leads.convertir' => 'Convertir un lead en client',
        'leads.supprimer' => 'Supprimer un lead',
        'bons.voir' => 'Voir les bons achetés, utilisés, disponibles',
        'bons.marquer-utilise' => 'Marquer un bon comme utilisé',
        'bons.gerer' => 'Créer, modifier, supprimer un bon',
        'operationnel' => 'Gestion opérationnelle (soutien, formations, activités, avis, clients, téléchargements, statistiques, paramètres)',
        'comptes.gerer' => 'Gérer les comptes du dashboard',
    ],
];
