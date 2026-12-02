import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// DTech brand: Navy Blue #000098 and Web Gold #FFD700.
const navy = {
    50: '#eef0ff', 100: '#dde1ff', 200: '#bcc3ff', 300: '#8f9bff', 400: '#5565ff',
    500: '#2030e8', 600: '#0a14c8', 700: '#0508b0', 800: '#000098', 900: '#000068',
    DEFAULT: '#000098',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy,
                gold: {
                    50: '#fffbe0', 100: '#fff4b3', 200: '#ffeb80', 300: '#ffe24d', 400: '#ffdc1f',
                    500: '#FFD700', 600: '#d9b600', 700: '#a68a00', 800: '#735f00',
                    DEFAULT: '#FFD700',
                },
                // Breeze's stock components (inputs, links, checkboxes) use "indigo"; mapping it to
                // the school's navy re-skins all of them without editing each file.
                indigo: navy,
            },
        },
    },

    plugins: [forms],
};
