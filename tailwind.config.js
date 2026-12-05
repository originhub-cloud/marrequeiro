import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Enums/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            // Paleta extraída do brasão e da bandeira do P.A. Marrequeiro
            colors: {
                // Azul royal (faixa "P.A MARREQUEIRO") — cor principal
                brand: {
                    50: '#EEF4FF',
                    100: '#DCE7FD',
                    200: '#B9CFFA',
                    300: '#8AAEF3',
                    400: '#5384E8',
                    500: '#2563D6',
                    600: '#1D4FBA',
                    700: '#1B3F94',
                    800: '#183474',
                    900: '#142A5C',
                },
                // Amarelo-ouro (faixa inferior da bandeira, estrela e moldura)
                gold: {
                    50: '#FFFBEA',
                    100: '#FFF3C4',
                    200: '#FFE68A',
                    300: '#FFD84D',
                    400: '#FBCB1F',
                    500: '#EBB30A',
                    600: '#C48F05',
                    700: '#9C6C08',
                },
                // Verde dos ramos de louro
                leaf: {
                    50: '#EDF9EF',
                    100: '#D3F0D8',
                    500: '#2E9E44',
                    600: '#23843A',
                    700: '#1C6A30',
                },
                ink: '#13213F',
                muted: '#5A6683',
                surface: '#F5F8FD',
                mist: '#EBEEF1',
                line: '#E1E7F2',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(20, 42, 92, .04), 0 4px 16px rgba(20, 42, 92, .06)',
                lift: '0 2px 4px rgba(20, 42, 92, .05), 0 12px 32px rgba(20, 42, 92, .12)',
                depth: '0 1px 2px rgba(20, 42, 92, .06), 0 10px 28px -6px rgba(20, 42, 92, .16)',
                'depth-lg': '0 2px 4px rgba(20, 42, 92, .06), 0 20px 40px -8px rgba(20, 42, 92, .24)',
            },
            borderRadius: {
                '4xl': '2rem',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: 0, transform: 'translateY(8px)' },
                    '100%': { opacity: 1, transform: 'translateY(0)' },
                },
            },
            animation: {
                'fade-up': 'fade-up .45s ease-out both',
            },
        },
    },

    plugins: [forms],
};
