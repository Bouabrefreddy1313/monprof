import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Tailwind du dashboard /marketing (chargé par resources/css/marketing.css via @config).
 * Ne scanne que les fichiers du module : le CSS reste léger et indépendant du site et de /admin.
 */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/marketing/**/*.blade.php',
        // Pages publiques des tunnels : CSS séparé (tailwind.tunnel.config.js)
        '!./resources/views/marketing/tunnels/public/**',
        './resources/js/marketing.js',
        './app/Http/Controllers/Marketing/**/*.php',
        './app/Models/Marketing/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/tailwind.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                orange: {
                    50: '#FFF5F0',
                    100: '#FFE8DD',
                    200: '#FFCDB6',
                    300: '#FFAB86',
                    400: '#FF8A5B',
                    500: '#FF6B35',
                    600: '#E85A2B',
                    700: '#C2461E',
                    800: '#9A391B',
                    900: '#7C311A',
                },
                bleu: {
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E3A5F',
                    900: '#0A1628',
                },
            },
            boxShadow: {
                carte: '0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06)',
                flottant: '0 12px 32px -8px rgba(16, 24, 40, 0.18)',
            },
        },
    },

    plugins: [forms],
};
