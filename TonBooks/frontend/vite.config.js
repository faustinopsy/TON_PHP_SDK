import { defineConfig } from 'vite';

export default defineConfig({
  root: '.',
  publicDir: false,

  server: {
    port: 5173,
    proxy: {
      '/api':        'http://localhost:8080',
      '/admin':      'http://localhost:8080',
      '/download':   'http://localhost:8080',
      '/biblioteca': 'http://localhost:8080',
      '/carrinho':   'http://localhost:8080',
      '/pagar':      'http://localhost:8080',
    },
  },

  build: {
    outDir: '../public/assets',
    assetsDir: '',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        store:   'src/pages/store.js',
        cart:    'src/pages/cart.js',
        payment: 'src/pages/payment.js',
        library: 'src/pages/library.js',
        admin:   'src/pages/admin.js',
        app:     'src/styles/app.css',
      },
    },
  },
});
