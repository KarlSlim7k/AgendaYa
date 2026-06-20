import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'serif'],
                body: ['"Schibsted Grotesk"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                paper: {
                    DEFAULT: '#F4EEE1',
                    dark: '#E9DFC9',
                },
                ink: {
                    DEFAULT: '#1B2030',
                    soft: '#4E5266',
                },
                terracotta: {
                    DEFAULT: '#C1502E',
                    dark: '#9A3D21',
                    light: '#E2A584',
                },
                sage: {
                    DEFAULT: '#56705F',
                    dark: '#3F5447',
                },
            },
        },
    },

    plugins: [forms],
};
