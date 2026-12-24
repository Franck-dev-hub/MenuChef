import { defineConfig, devices } from '@playwright/test';

// Runs in the Playwright image on the network of the dev stack: see "castor tests:e2e".
// The dev server accepts its own host name only, so Chrome resolves it to the caddy service.
const host = 'menuchef.test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: true,
  forbidOnly: !!process.env['CI'],
  retries: process.env['CI'] ? 2 : 0,
  // Not half the cores: on a big machine, that many browsers slow the dev server into timeouts.
  workers: process.env['CI'] ? 2 : 4,
  reporter: process.env['CI'] ? 'github' : 'list',
  use: {
    baseURL: process.env['E2E_BASE_URL'] ?? `http://${host}`,
    launchOptions: { args: [`--host-resolver-rules=MAP ${host} caddy`] },
    trace: 'on-first-retry',
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
    { name: 'mobile', use: { ...devices['Pixel 7'] } },
  ],
});
