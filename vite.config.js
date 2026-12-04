import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue'; // Modul 7: plugin Vue

export default defineConfig({
    plugins: [
        laravel({
            // wms.css + wms.js dipakai halaman Blade; app.js = titik masuk SPA Inertia
            input: ['resources/css/wms.css', 'resources/js/wms.js', 'resources/js/app.js'],
            refresh: true,
        }),
        vue(), // daftarkan plugin Vue
    ],
});
