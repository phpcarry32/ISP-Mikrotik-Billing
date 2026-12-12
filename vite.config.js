import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ command }) => {
    return {
        // Relative, so one build works at a domain root and in a subfolder.
        base: command === 'build' ? './' : '/',
        plugins: [
            laravel({
                input: [
                    'resources/css/app.css',
                    'resources/css/portal.css',
                    'resources/sass/app.scss',
                    'resources/js/app.js',
                    'resources/sass/main-site.scss',
                    'resources/sass/guest.scss',
                    'resources/js/main-site.js',
                ],
                refresh: true,
            }),
        ],
        css: {
            preprocessorOptions: {
                scss: {
                    // Suppress Sass deprecation warnings from Bootstrap 5 internals.
                    // Migrate to @use/@forward when Bootstrap adds full support.
                    silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
                },
            },
        },
    };
});
