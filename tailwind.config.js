import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Le dashboard /marketing a sa propre configuration (tailwind.marketing.config.js)
        '!./resources/views/marketing/**',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                admin: ['Nunito', ...defaultTheme.fontFamily.sans],
            },
            // Couleurs du site (dashboard /admin)
            colors: {
                marque: {
                    orange: '#FF6B35',
                    'orange-fonce': '#E85A2B',
                    'orange-clair': '#FFF3EE',
                    bleu: '#0A1628',
                    'bleu-moyen': '#1E3A5F',
                    'bleu-vif': '#2563EB',
                    'bleu-clair': '#EFF6FF',
                },
            },
        },
    },

    plugins: [forms],
};
