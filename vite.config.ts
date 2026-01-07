import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'path';

export default defineConfig({
  plugins: [react()],
  root: '.',
  publicDir: false,
  build: {
    manifest: true,
    outDir: 'public/dist',
    emptyOutDir: true,
    rollupOptions: {
      input: {
        'campaign-wizard': resolve(__dirname, 'resources/js/campaign-wizard.tsx'),
        'campaign-wizard-css': resolve(__dirname, 'resources/css/campaign-wizard.css'),
        'chat-app': resolve(__dirname, 'resources/js/chat-app.tsx'),
        'groups-create': resolve(__dirname, 'resources/js/groups-create.tsx'),
        'groups-create-enhanced': resolve(__dirname, 'resources/js/groups-create-enhanced.tsx'),
      },
    },
  },
  server: {
    hmr: {
      host: 'localhost',
    },
  },
  resolve: {
    alias: {
      '@': resolve(__dirname, 'resources/js'),
      '@/components': resolve(__dirname, 'resources/js/components'),
      '@/lib': resolve(__dirname, 'resources/js/lib'),
    },
  },
  css: {
    postcss: './postcss.config.js',
  },
});