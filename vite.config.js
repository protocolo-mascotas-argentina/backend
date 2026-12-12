import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/app.css',
                'resources/css/share-buttons.css',
                'resources/css/custom-selector.css',
                'resources/js/share-buttons.js',
                'resources/js/search-pets.js',
                'resources/css/seguimiento.css',
                'resources/js/seguimiento/app.js',
                'resources/js/seguimiento/sw-register.js',
            ],
            refresh: true,
        }),
    ],
});
