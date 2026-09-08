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
                sans: ['Manrope', ...defaultTheme.fontFamily.sans],
                display: ['Playfair Display', 'Times New Roman', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                paper: '#F0EFEB',
                sky: '#B7D0EA',
                mist: '#B0B2E7',
                navy: {
                    50: '#F3F6FA',
                    100: '#E4EAF1',
                    200: '#C9D7E6',
                    300: '#B7D0EA',
                    400: '#7EA3C7',
                    500: '#4A7199',
                    600: '#264771',
                    700: '#1E3A5C',
                    800: '#182F4A',
                    900: '#15283F',
                },
            },
        },
    },

    plugins: [forms],
};
