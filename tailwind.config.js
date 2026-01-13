import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    safelist: [
        'bg-blue-50',
        'text-blue-800',
        'bg-blue-500',
        'bg-blue-100',
        'text-blue-800',
        'bg-orange-50',
        'text-orange-800',
        'bg-orange-500',
        'bg-orange-100',
        'text-orange-800',
        'bg-green-50',
        'text-green-800',
        'bg-green-500',
        'bg-green-100',
        'text-green-800',
        'bg-purple-100',
        'text-purple-800',
        'bg-purple-600',
        'bg-purple-100',
        'text-purple-800',
        'bg-amber-50',
        'text-amber-900',
        'bg-amber-700',
        'bg-amber-100',
        'text-amber-800',
        'bg-gray-100',
        'text-gray-700',
        'bg-gray-400',
        'bg-gray-100',
        'text-gray-800',
        'bg-red-50',
        'text-red-700',
        'bg-red-500',
        'bg-red-100',
        'text-red-800',
        'bg-yellow-100',
        'text-yellow-800',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Google Sans Flex"', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
