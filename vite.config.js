import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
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
                'resources/css/filament/bai-viet.css',
            ],
            refresh: true,
            fonts: [
                // Tep phong duoc tai ve luc build va phuc vu tu may chu minh: trinh duyet khach khong goi ra ngoai.
                google('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // preload: false de trinh duyet chi tai bo ky tu va do dam ma trang that su dung.
                google('Be Vietnam Pro', {
                    weights: [400, 500, 600, 700],
                    subsets: ['latin', 'latin-ext', 'vietnamese'],
                    preload: false,
                }),
                google('Bricolage Grotesque', {
                    weights: [500, 600, 700],
                    subsets: ['latin', 'latin-ext', 'vietnamese'],
                    preload: false,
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
