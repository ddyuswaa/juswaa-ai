import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['variant', '&:where(.dark, .dark *)'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                stone: {
                    50: 'rgb(var(--color-stone-50) / <alpha-value>)',
                    100: 'rgb(var(--color-stone-100) / <alpha-value>)',
                    200: 'rgb(var(--color-stone-200) / <alpha-value>)',
                    300: 'rgb(var(--color-stone-300) / <alpha-value>)',
                    400: 'rgb(var(--color-stone-400) / <alpha-value>)',
                    500: 'rgb(var(--color-stone-500) / <alpha-value>)',
                    600: 'rgb(var(--color-stone-600) / <alpha-value>)',
                    700: 'rgb(var(--color-stone-700) / <alpha-value>)',
                    800: 'rgb(var(--color-stone-800) / <alpha-value>)',
                    900: 'rgb(var(--color-stone-900) / <alpha-value>)',
                    950: 'rgb(var(--color-stone-950) / <alpha-value>)',
                },
            },
        },
    },

    plugins: [forms],
};
