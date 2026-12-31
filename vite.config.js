import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import { networkInterfaces } from 'node:os';
import { defineConfig, lazyPlugins } from 'vite-plus';

// Dia chi Wi-Fi/LAN cua may (uu tien 192.168.x, 10.x; bo card ao WSL, Docker 172.x) de may khac cung mang nap duoc tai nguyen.
const ipLan = Object.values(networkInterfaces()).flat()
    .filter((i) => i?.family === 'IPv4' && ! i.internal)
    .map((i) => i.address)
    .sort((a, b) => /^(192\.168|10)\./.test(b) - /^(192\.168|10)\./.test(a))[0];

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
                'resources/css/tong-ket-nam.css',
                'resources/js/tong-ket-nam/ung-dung.js',
            ],
            refresh: true,
            fonts: [
                // Tep phong duoc tai ve luc build va phuc vu tu may chu minh: trinh duyet khach khong goi ra ngoai.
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
                // Chi trang Recap 2026 dung.
                google('Phudu', {
                    weights: [600, 700, 800],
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
        host: '0.0.0.0',
        hmr: ipLan ? { host: ipLan } : undefined,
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
