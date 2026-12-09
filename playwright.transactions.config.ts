import { defineConfig, devices } from '@playwright/test';

const TX_BASE_URL = process.env.E2E_TX_BASE_URL || 'http://127.0.0.1:8018';

export default defineConfig({
  testDir: './tests/e2e/transactions',
  timeout: 180000,
  expect: {
    timeout: 15000,
  },
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: 0,
  workers: 1,
  globalSetup: './tests/e2e/transactions/global-setup.ts',
  webServer: {
    command: 'php -S 127.0.0.1:8018 -t public server.php',
    url: `${TX_BASE_URL}/api/health`,
    reuseExistingServer: false,
    timeout: 30000,
    env: {
      DB_DATABASE: 'storage/framework/testing/ere-e2e.sqlite',
      SESSION_DRIVER: 'database',
      APP_ENV: 'local',
    },
  },
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report-transactions', open: 'never' }],
  ],
  use: {
    baseURL: TX_BASE_URL,
    trace: 'on-first-retry',
    screenshot: 'on',
    viewport: { width: 1440, height: 900 },
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
});
