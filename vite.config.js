import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [laravel({ input: ['resources/css/site.css', 'resources/css/shore.css', 'resources/js/site.js'], refresh: true })],
    // three.js is large, and only the home page downloads it.
    build: { chunkSizeWarningLimit: 900 },
});
