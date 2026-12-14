<?php

/*
|--------------------------------------------------------------------------
| Dashboard marketing (/marketing)
|--------------------------------------------------------------------------
|
| Valeurs par défaut des paramètres d'envoi. Elles sont modifiables depuis la
| page Paramètres du dashboard (table mkt_settings) : la base de données a
| priorité sur ces valeurs (voir App\Services\Marketing\Parametres).
|
*/

return [

    // Nombre maximum d'e-mails par campagne
    'emails_per_campaign' => (int) env('MKT_EMAILS_PER_CAMPAIGN', 50),

    // Délai en secondes entre deux e-mails
    'delay_seconds' => (int) env('MKT_DELAY_SECONDS', 45),

    // Plafond global d'e-mails marketing par jour (campagnes, séquences et tests confondus)
    'daily_limit' => (int) env('MKT_DAILY_LIMIT', 150),

    // Fuseau horaire de saisie et d'affichage des dates de programmation (l'application stocke en UTC)
    'fuseau' => 'Africa/Abidjan',

    // Plage horaire et jours autorisés pour les e-mails marketing (modifiables dans Paramètres).
    // Jours au format ISO : 1 = lundi … 7 = dimanche.
    'plage_debut' => env('MKT_PLAGE_DEBUT', '08:00'),
    'plage_fin' => env('MKT_PLAGE_FIN', '19:00'),
    'jours_envoi' => env('MKT_JOURS_ENVOI', '1,2,3,4,5,6'),

    // Adresse qui reçoit les notifications de démarrage / fin des campagnes programmées
    'email_notifications' => env('MKT_EMAIL_NOTIFICATIONS', env('MAIL_FROM_ADDRESS')),

    // Une campagne programmée en retard de plus de N heures (cron arrêté) n'est pas envoyée automatiquement
    'retard_max_heures' => 24,

    // File d'attente des envois marketing : traitée après "default" (mails du site prioritaires)
    'queue' => 'marketing',

    // Pied de page des e-mails marketing
    'entreprise' => [
        'nom' => 'Monprofchezmoi',
        'adresse' => "Riviera 4 Synacassi 1, Abidjan, Côte d'Ivoire",
        'site' => 'https://monprofchezmoi-ci.com',
        'logo' => 'asset/img/logo.png',
    ],

    // Bouton ajouté en bas de chaque e-mail de campagne (le clic est suivi dans les statistiques)
    'bouton_site' => [
        'libelle' => env('MKT_BOUTON_SITE_LIBELLE', 'Découvrir notre site'),
        'url' => env('MKT_BOUTON_SITE_URL', 'https://monprofchezmoi-ci.com'),
    ],

];
