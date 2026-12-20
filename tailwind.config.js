import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Storefront design system. The admin panel uses Metronic and does not load this CSS.
 *
 * Palette: warm neutrals (canvas, line, muted) with a single violet accent.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './resources/views/storefront/**/*.blade.php',
        './resources/views/components/storefront/**/*.blade.php',
        './resources/views/errors/storefront.blade.php',
        './resources/views/auth/*.blade.php',
        './resources/views/layouts/guest.blade.php',
        './resources/js/storefront.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    DEFAULT: '#19191d',
                    soft: '#39383e',
                },
                muted: {
                    DEFAULT: '#626169',
                    soft: '#65646c',
                },
                canvas: {
                    DEFAULT: '#f8f8f4',
                    soft: '#fcfbf8',
                    deep: '#ecece7',
                },
                line: {
                    DEFAULT: '#d8d8d0',
                    soft: '#e9e9e4',
                    strong: '#bdbdb7',
                },
                brand: {
                    50: '#f8f5ff',
                    100: '#efe9ff',
                    200: '#dfcfff',
                    300: '#bda6f8',
                    400: '#a284ee',
                    500: '#865ce0',
                    600: '#7142cd',
                    700: '#6535b8',
                    800: '#502c94',
                    900: '#3b226a',
                },
            },
            borderRadius: {
                card: '0.25rem',
            },
            boxShadow: {
                card: '0 1px 2px rgba(30, 28, 25, 0.04), 0 10px 28px -14px rgba(30, 28, 25, 0.14)',
                'card-hover': '0 2px 4px rgba(30, 28, 25, 0.05), 0 22px 44px -18px rgba(30, 28, 25, 0.24)',
                soft: '0 1px 2px rgba(30, 28, 25, 0.05)',
            },
            maxWidth: {
                prose: '68ch',
            },
            letterSpacing: {
                tightest: '-0.035em',
            },
            transitionTimingFunction: {
                soft: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },

    plugins: [forms],
};
