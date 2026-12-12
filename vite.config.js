import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

function resolveBaseSubpath(env) {
    const raw = (env.APP_SUBPATH || env.ASSET_URL || '').trim();
    if (raw) {
        try {
            const path = raw.includes('://') ? new URL(raw).pathname : raw;
            const clean = path.replace(/^\/+|\/+$/g, '');
            return clean ? `/${clean}` : '';
        } catch {
            // Fall through to APP_URL inspection
        }
    }

    if (env.APP_ENV === 'production' && env.APP_URL) {
        try {
            const path = new URL(env.APP_URL).pathname.replace(/^\/+|\/+$/g, '');
            return path ? `/${path}` : '';
        } catch {
            return '';
        }
    }

    return '';
}

export default defineConfig(({ command, mode }) => {
    const env = { ...loadEnv(mode, process.cwd(), ''), ...process.env };
    const subpath = resolveBaseSubpath(env);

    return {
        base: command === 'build' ? `${subpath}/build/` : undefined,
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.jsx'],
                refresh: true,
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600, 700],
                    }),
                ],
            }),
            react(),
            tailwindcss(),
        ],
        server: {
            host: '127.0.0.1',
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
