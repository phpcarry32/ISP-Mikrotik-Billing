import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ command, mode }) => {
    const env = loadEnv(mode, process.cwd(), 'APP_');
    const appPath = new URL(env.APP_URL || 'http://localhost').pathname.replace(/\/+$/, '');
    return {
        base: command === 'build' ? `${appPath}/build/` : '/',
        plugins: [
            laravel({
                input: [
                    'resources/css/app.css',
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
