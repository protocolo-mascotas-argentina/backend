import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';
import daisyui from 'daisyui';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/View/Components/**/*.php',
    ],

    darkMode: 'class', // Use .dark class for theme switching

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms, typography, daisyui],

    // Gradual, opt-in daisyUI adoption:
    // - every daisyUI class is namespaced with `dui-` so it cannot collide with
    //   the legacy `.btn` / `.card` / `.footer` class names already used in Blade
    // - `base: false` keeps daisyUI from restyling raw elements (html, body, a,
    //   input...), so untouched pages render exactly as before
    // - theme colors are exposed as CSS variables on `:root` + `[data-theme]`,
    //   so a converted section can be forced with `data-theme="mm|mmdark"`
    //
    // Themes mirror the legacy Tailwind palette already used across the Blade views:
    // orange-500 brand (also the `theme-color` meta), indigo buttons, gray surfaces.
    daisyui: {
        themes: [
            {
                mm: {
                    'color-scheme': 'light',
                    primary: '#f97316', // orange-500 - brand / theme-color meta
                    'primary-content': '#ffffff',
                    secondary: '#4f46e5', // indigo-600 - legacy primary buttons
                    'secondary-content': '#ffffff',
                    accent: '#fbbf24', // amber-400
                    'accent-content': '#451a03',
                    neutral: '#374151', // gray-700
                    'neutral-content': '#f9fafb',
                    'base-100': '#ffffff',
                    'base-200': '#f9fafb', // gray-50
                    'base-300': '#e5e7eb', // gray-200
                    'base-content': '#111827', // gray-900
                    info: '#2563eb', // blue-600
                    success: '#16a34a', // green-600
                    warning: '#d97706', // amber-600
                    error: '#dc2626', // red-600
                    '--rounded-box': '1rem', // rounded-2xl cards
                    '--rounded-btn': '0.5rem', // rounded-lg buttons
                    '--rounded-badge': '9999px',
                    '--btn-text-case': 'none',
                },
            },
            {
                mmdark: {
                    'color-scheme': 'dark',
                    primary: '#f97316',
                    'primary-content': '#ffffff',
                    secondary: '#6366f1', // indigo-500 - lifted for dark surfaces
                    'secondary-content': '#ffffff',
                    accent: '#fbbf24',
                    'accent-content': '#451a03',
                    neutral: '#1f2937', // gray-800
                    'neutral-content': '#f3f4f6',
                    'base-100': '#111827', // gray-900
                    'base-200': '#1f2937', // gray-800
                    'base-300': '#374151', // gray-700
                    'base-content': '#f3f4f6', // gray-100
                    info: '#3b82f6', // blue-500
                    success: '#22c55e', // green-500
                    warning: '#f59e0b', // amber-500
                    error: '#ef4444', // red-500
                    '--rounded-box': '1rem',
                    '--rounded-btn': '0.5rem',
                    '--rounded-badge': '9999px',
                    '--btn-text-case': 'none',
                },
            },
        ],
        darkTheme: 'mmdark',
        base: false,
        styled: true,
        utils: true,
        prefix: 'dui-',
        logs: false,
        themeRoot: ':root',
    },
};
