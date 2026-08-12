import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * DHRS design tokens — source of truth (§1 of UI/UX spec).
 * Do not hardcode hex values in views; use these tokens.
 */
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
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                /* Brand / accents — used for actions, active nav, links only */
                primary: {
                    DEFAULT: '#1D6FA5',
                    dark: '#155380',
                },
                'primary-tint': '#EAF3FA',
                secondary: '#0F9B8E',

                /* Neutrals — dominate the UI */
                bg: '#F5F7FA',
                surface: '#FFFFFF',
                border: '#E2E8F0',
                'text-primary': '#1A2433',
                'text-secondary': '#5B6B7E',
                'text-muted': '#94A3B8',

                /* Status colors: solid = text/dot, bg = chip background */
                success: {
                    DEFAULT: '#16A34A',
                    bg: '#F0FDF4',
                },
                warning: {
                    DEFAULT: '#D97706',
                    bg: '#FFFBEB',
                },
                danger: {
                    DEFAULT: '#DC2626',
                    bg: '#FEF2F2',
                },
                info: {
                    DEFAULT: '#0284C7',
                    bg: '#F0F9FF',
                },

                /* Legacy alias mapped to new tokens so existing views inherit the palette */
                medical: {
                    blue: '#1D6FA5',
                    teal: '#0F9B8E',
                    light: '#F5F7FA',
                },
            },
        },
    },

    plugins: [forms],
};