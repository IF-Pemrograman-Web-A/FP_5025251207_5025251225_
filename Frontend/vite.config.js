import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const backend = 'http://127.0.0.1:8000';
export default defineConfig(({ command }) => ({
  plugins: [react()],
  base: command === 'build' ? '/app/' : '/',
  build: { outDir: '../backend/public/app', emptyOutDir: true },
  server: { proxy: { '/api': backend, '/uploads': backend } },
}));