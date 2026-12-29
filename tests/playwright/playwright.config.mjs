import { defineConfig } from '@playwright/test';

const baseURL = process.env.APP_URL || '';

export default defineConfig({
  testDir: '.',
  timeout: 30000,
  retries: 0,
  use: {
    baseURL,
    ignoreHTTPSErrors: true,
    trace: 'on-first-retry',
  },
  projects: [
    { name: 'desktop-chrome', use: { viewport: { width: 1366, height: 768 } } },
    { name: 'mobile-viewport', use: { viewport: { width: 390, height: 844 } } },
  ],
});
