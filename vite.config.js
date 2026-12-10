import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Dashboard /admin
                'resources/css/admin.css',
                'resources/js/admin.js',
                // Dashboard /marketing
                'resources/css/marketing.css',
                'resources/js/marketing.js',
                'resources/js/marketing-editeur.js',
                'resources/js/marketing-graphique.js',
                // Pages publiques des tunnels (/p/…)
                'resources/css/tunnel.css',
            ],
            refresh: true,
        }),
    ],
});
