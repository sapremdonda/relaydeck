import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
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
            colors: {
                indigo: {
                    50: '#FFF3EE',
                    100: '#FFE4D8',
                    200: '#FEC6AE',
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
                    50: '#FBF8F3',
                    100: '#F4EFE7',
                    200: '#E8E1D6',
                    300: '#D5CBBC',
                    400: '#A39887',
                    500: '#6F6557',
                    600: '#575045',
                    700: '#403A33',
                    800: '#2A2520',
                    900: '#17130F',
                    950: '#0D0B08',
                },
                ink: '#17130F',
                paper: '#FBF8F3',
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
            },
        },
    },

    plugins: [forms],
};
