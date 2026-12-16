import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Instrument Serif"', 'Georgia', ...defaultTheme.fontFamily.serif],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            // RelayDeck palette: warm paper, near-black ink and one vermilion
            // accent (the baton). `indigo` is remapped to the accent and `gray`
            // to warm neutrals, so every screen in the app follows the brand.
            // Neutrals, surfaces and accent tints are CSS variables (see
            // resources/css/app.css) so the whole UI flips for dark mode
            // without a `dark:` variant on every class.
            colors: {
                indigo: {
                    50: 'rgb(var(--accent-50) / <alpha-value>)',
                    100: 'rgb(var(--accent-100) / <alpha-value>)',
                    200: 'rgb(var(--accent-200) / <alpha-value>)',
                    300: '#FB9E7A',
                    400: '#F6774A',
                    500: '#EE5A2A',
                    600: '#C9461A',
                    700: '#A53814',
                    800: '#842F14',
                    900: '#6B2914',
                    950: '#3A1207',
                },
                gray: {
                    50: 'rgb(var(--gray-50) / <alpha-value>)',
                    100: 'rgb(var(--gray-100) / <alpha-value>)',
                    200: 'rgb(var(--gray-200) / <alpha-value>)',
                    300: 'rgb(var(--gray-300) / <alpha-value>)',
                    400: 'rgb(var(--gray-400) / <alpha-value>)',
                    500: 'rgb(var(--gray-500) / <alpha-value>)',
                    600: 'rgb(var(--gray-600) / <alpha-value>)',
                    700: 'rgb(var(--gray-700) / <alpha-value>)',
                    800: 'rgb(var(--gray-800) / <alpha-value>)',
                    900: 'rgb(var(--gray-900) / <alpha-value>)',
                    950: 'rgb(var(--gray-950) / <alpha-value>)',
                },
                // Page background, raised surfaces and primary text.
                paper: 'rgb(var(--paper) / <alpha-value>)',
                surface: 'rgb(var(--surface) / <alpha-value>)',
                fg: 'rgb(var(--fg) / <alpha-value>)',
                // Always-dark ink for dark panels and buttons, in both themes.
                ink: '#17130F',
                accent: '#EE5A2A',
            },
            keyframes: {
                marquee: {
                    from: { transform: 'translateX(0)' },
                    to: { transform: 'translateX(-50%)' },
                },
                'float-y': {
                    '0%, 100%': { transform: 'translateY(0)' },
                    '50%': { transform: 'translateY(-8px)' },
                },
                'pop-in': {
                    '0%': { opacity: '0', transform: 'translateY(6px) scale(0.96)' },
                    '100%': { opacity: '1', transform: 'translateY(0) scale(1)' },
                },
                wiggle: {
                    '0%, 100%': { transform: 'rotate(0)' },
                    '20%': { transform: 'rotate(-12deg)' },
                    '40%': { transform: 'rotate(10deg)' },
                    '60%': { transform: 'rotate(-6deg)' },
                    '80%': { transform: 'rotate(4deg)' },
                },
                'soft-pulse': {
                    '0%, 100%': { opacity: '1' },
                    '50%': { opacity: '0.35' },
                },
                settle: {
                    '0%': { boxShadow: '0 0 0 0 rgb(238 90 42 / 0.55)' },
                    '100%': { boxShadow: '0 0 0 10px rgb(238 90 42 / 0)' },
                },
            },
            animation: {
                marquee: 'marquee 40s linear infinite',
                'float-y': 'float-y 6s ease-in-out infinite',
                'pop-in': 'pop-in 0.35s cubic-bezier(0.2, 0.8, 0.2, 1) both',
                wiggle: 'wiggle 0.9s ease-in-out',
                settle: 'settle 0.9s ease-out',
                'soft-pulse': 'soft-pulse 2.4s ease-in-out infinite',
            },
        },
    },

    plugins: [forms],
};
