import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/cua-hang.css',
                'resources/js/app.js',
                'resources/js/ngon-ngu.js',
                'resources/css/ngon-ngu.css',
                'resources/js/passkeys.js',
                'resources/js/filament/keo-tha-khoi.js',
                'resources/js/quet-ho.js',
                'resources/css/filament/bai-viet.css',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ]),
    build: {
        rollupOptions: { preserveEntrySignatures: 'strict' },
    },
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
