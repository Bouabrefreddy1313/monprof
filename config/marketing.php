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

    // File d'attente des envois marketing : traitée après "default" (mails du site prioritaires)
    'queue' => 'marketing',

    // Pied de page des e-mails marketing
    'entreprise' => [
        'nom' => 'Monprofchezmoi',
        'adresse' => "Riviera 4 Synacassi 1, Abidjan, Côte d'Ivoire",
        'site' => 'https://monprofchezmoi-ci.com',
        'logo' => 'asset/img/logo.png',
    ],

];
