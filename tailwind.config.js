import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                ink: {
                    50: '#f4f7f7',
                    100: '#e3eceb',
                    200: '#c5d7d5',
                    700: '#2f4f4c',
                    800: '#1f3533',
                    900: '#142422',
                    950: '#0b1615',
                },
                brass: {
                    400: '#c4a35a',
                    500: '#a8843d',
                    600: '#8a6a2f',
                },
            },
            fontFamily: {
                display: ['"Fraunces"', ...defaultTheme.fontFamily.serif],
                sans: ['"Source Sans 3"', ...defaultTheme.fontFamily.sans],
            },
        },
    },
    plugins: [forms],
};
