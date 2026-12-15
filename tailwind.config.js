import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Manrope', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    DEFAULT: '#7655D9',
                    50: '#F4F0FD',
                    100: '#E8E0FB',
                    500: '#7655D9',
                    600: '#6341C7',
                    700: '#5132AB',
                },
                accent: {
                    DEFAULT: '#25B987',
                    50: '#ECFDF6',
                    500: '#25B987',
                    600: '#1D9C71',
                },
                surface: {
                    light: '#F7F7FC',
                    dark: '#12111A',
                },
                ink: {
                    light: '#242238',
                    dark: '#F4F4F8',
                },
            },
        },
    },

    plugins: [forms],
};
