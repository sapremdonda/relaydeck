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
                sans: ['"Open Sans"', ...defaultTheme.fontFamily.sans],
                display: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            // Brand palette (deep ink + teal, inspired by dondasoftworks.com).
            // `indigo` is remapped so every accent in the app picks up the teal,
            // and `gray` becomes a cool, slightly teal-tinted neutral.
            colors: {
                indigo: {
                    50: '#EEF7FA',
                    100: '#E5F2F6',
                    200: '#CFE6EC',
                    300: '#9FCFDC',
                    400: '#4D9DB8',
                    500: '#13708F',
                    600: '#0B5A7C',
                    700: '#094A66',
                    800: '#083B51',
                    900: '#06222D',
                    950: '#041820',
                },
                gray: {
                    50: '#F7FAFB',
                    100: '#EEF3F5',
                    200: '#DFE8EB',
                    300: '#C5D3D8',
                    400: '#8FA4AC',
                    500: '#4A6670',
                    600: '#3A535C',
                    700: '#2A434B',
                    800: '#1B323A',
                    900: '#06222D',
                    950: '#041820',
                },
                ink: '#06222D',
                gold: '#8F6200',
            },
        },
    },

    plugins: [forms],
};
