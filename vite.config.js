import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/smart-sawah.css',
                'resources/css/smart-sawah-tambahan.css',
                'resources/js/smart-sawah.js',
                'resources/js/notifikasi.js',
                'resources/css/rekomendasi.css',
                'resources/js/rekomendasi.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },

        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});