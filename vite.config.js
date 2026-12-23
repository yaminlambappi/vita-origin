import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        origin: 'http://127.0.0.1:5173',
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/access.css',
                'resources/js/app.js',
                'resources/css/liquid.css',
                'resources/js/liquid/index.js',
            ],
            refresh: true,
        }),
    ],
});
