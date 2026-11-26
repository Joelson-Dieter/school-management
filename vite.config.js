import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const appUrl = env.APP_URL || 'https://school-management.test';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        server: {
            host: 'localhost',
            port: 5173,
            strictPort: true,
            cors: {
                origin: [
                    appUrl,
                    /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/,
                    /^https?:\/\/[a-z0-9-]+\.test(:\d+)?$/,
                ],
            },
        },
    };
});