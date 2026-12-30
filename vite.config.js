import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// Builds into public/assets/build with a manifest that asset() reads.
// Node is only used here, on a developer's computer. The live server never runs it.
export default defineConfig({
    plugins: [tailwindcss()],
    publicDir: false,
    base: './',
    build: {
        outDir: 'public/assets/build',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: {
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js', 'resources/js/tracking.js'],
        },
    },
});
