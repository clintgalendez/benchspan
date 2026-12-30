import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: 'e2e',
  workers: 1,
  use: { baseURL: 'http://127.0.0.1:8712', browserName: 'chromium' },
  // Each server has its own PHP process and database connection.
  webServer: [
    ...[8712, 8713].map((port) => ({
      command: 'php artisan serve --host=127.0.0.1 --port=' + port + ' --no-reload',
      url: 'http://127.0.0.1:' + port + '/up',
      timeout: 30000,
    })),
    {
      command:
        'npx vite preview frontend --outDir ../demo --base /benchspan/ --host 127.0.0.1 --port 8714 --strictPort',
      url: 'http://127.0.0.1:8714/benchspan/',
    },
  ],
})
