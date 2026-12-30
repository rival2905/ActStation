import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { localVision } from './resources/js/photobooth/ai/local-vision.js';

export default defineConfig({
    plugins: [
        localVision(),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/scheduler/main.js',
                'resources/js/wedding/main.js',
                'resources/js/photobooth-tools.js',
                'resources/js/photobooth/studio.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        vue(),
    ],
    optimizeDeps: { exclude: ['@mediapipe/tasks-vision'] },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
