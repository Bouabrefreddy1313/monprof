<?php

/*
|--------------------------------------------------------------------------
| Thème de Noël du site public
|--------------------------------------------------------------------------
|
| Neige, chapeaux de Père Noël, guirlande… ajoutés par-dessus le design du site
| (middleware App\Http\Middleware\ThemeNoel). Affiché seulement si « actif » est vrai
| ET si la date du jour (heure d'Abidjan) est comprise entre « debut » et « fin » inclus.
|
| Pour tout retirer : NOEL_THEME=false dans le .env, puis php artisan config:clear
|
*/

return [

    'actif' => env('NOEL_THEME', true),

    'debut' => '2026-12-01',

    'fin' => '2027-01-06',

    // Message ajouté en bas du footer
    'message_footer' => "🎄 Toute l'équipe Monprofchezmoi vous souhaite de joyeuses fêtes !",

    // Pages jamais décorées (admin, dashboard marketing, tunnels, suivi des e-mails, API…)
    'exclusions' => [
        'admin', 'admin/*',
        'marketing', 'marketing/*',
        'p/*', 't/*', 'desinscription/*',
        'api/*',
        'particuliers/admin', 'particuliers/admin/*',
        'particuliers/superadmin', 'particuliers/superadmin/*',
        'particuliers/api/*',
        'entreprises/admin', 'entreprises/admin/*',
        'entreprises/commercial', 'entreprises/commercial/*',
    ],

];
