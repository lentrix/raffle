import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Marian blue (#1338BE) is the app's main color, at 700.
                marian: {
                    50: '#eef3ff',
                    100: '#dbe4fe',
                    200: '#bfcffe',
                    300: '#93affd',
                    400: '#6085f9',
                    500: '#3b5ef5',
                    600: '#2541ea',
                    700: '#1338be',
                    800: '#17309a',
                    900: '#192d7a',
                    950: '#141d4a',
                    DEFAULT: '#1338be',
                },
            },
        },
    },

    plugins: [forms],
};
