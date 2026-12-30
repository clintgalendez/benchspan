import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: 'e2e',
  workers: 1,
  use: { baseURL: 'http://127.0.0.1:8712', browserName: 'chromium' },
  webServer: {
    command: 'php artisan serve --host=127.0.0.1 --port=8712 --no-reload',
    url: 'http://127.0.0.1:8712/up',
    timeout: 30000,
  },
})
