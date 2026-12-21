import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
            ],
            // Compiled assets are committed in public/compiled so the project
            // runs on XAMPP without Node.js (see README).
            buildDirectory: 'compiled',
            refresh: true,
        }),
        tailwindcss(),
    ],
    // Relative URLs inside built CSS/JS (fonts, lazy chunks): the site also
    // works from a sub-folder such as http://localhost/lumiere/public
    experimental: {
        renderBuiltUrl(filename, { hostType }) {
            if (hostType !== 'html') {
                return { relative: true };
            }
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
