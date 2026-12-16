import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const serverUrl = process.env.LARAVEL_SERVER_URL || 'http://127.0.0.1:8000';

export default defineConfig({
    plugins: [react()],
    server: {
        proxy: {
            '/api': serverUrl,
            '/sanctum': serverUrl,
            '/storage': serverUrl,
        },
    },
});
