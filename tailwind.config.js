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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                'shop-primary': 'var(--shop-primary)',
                'shop-secondary': 'var(--shop-secondary)',
                'shop-accent': 'var(--shop-accent)',
            },
            keyframes: {
                'fade-in-up': {
                    '0%': { opacity: '0', transform: 'translateY(16px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'glow-pulse': {
                    '0%, 100%': {
                        boxShadow: '0 0 0 0 color-mix(in srgb, var(--shop-primary) 0%, transparent)',
                    },
                    '50%': {
                        boxShadow: '0 0 16px 2px color-mix(in srgb, var(--shop-primary) 35%, transparent)',
                    },
                },
                'badge-pulse': {
                    '0%, 100%': { transform: 'scale(1)' },
                    '50%': { transform: 'scale(1.06)' },
                },
                'slide-in-right': {
                    '0%': { transform: 'translateX(100%)' },
                    '100%': { transform: 'translateX(0)' },
                },
                ticker: {
                    '0%': { transform: 'translateX(0)' },
                    '100%': { transform: 'translateX(-50%)' },
                },
                'cart-badge-pop': {
                    '0%': { transform: 'scale(1)' },
                    '40%': { transform: 'scale(1.35)' },
                    '100%': { transform: 'scale(1)' },
                },
            },
            animation: {
                'fade-in-up': 'fade-in-up 0.5s ease-out forwards',
                'glow-pulse': 'glow-pulse 2.5s ease-in-out infinite',
                'badge-pulse': 'badge-pulse 2s ease-in-out infinite',
                'slide-in-right': 'slide-in-right 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards',
                ticker: 'ticker 28s linear infinite',
                'cart-badge-pop': 'cart-badge-pop 0.4s ease-out',
            },
        },
    },

    plugins: [forms],
};
