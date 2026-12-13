import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/siteplan.js',
                'resources/js/unit-live.js',
                'resources/js/map.js',
                'resources/js/payment.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
