import defaultTheme from 'tailwindcss/defaultTheme';

/**
 * Tailwind des pages publiques des tunnels (/p/…), chargé par resources/css/tunnel.css via @config.
 * Ne scanne que les modèles de pages : CSS minimal pour un affichage rapide sur mobile.
 */
/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/marketing/tunnels/public/**/*.blade.php'],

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
                    400: '#FF8A5B',
                    500: '#FF6B35',
                    600: '#E85A2B',
                    700: '#C2461E',
                },
                bleu: {
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E3A5F',
                    900: '#0A1628',
                },
            },
        },
    },
};
