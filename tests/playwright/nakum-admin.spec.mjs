import { test, expect } from '@playwright/test';

const appUrl = (process.env.APP_URL || '').replace(/\/$/, '');
const adminUser = process.env.ADMIN_USER || 'ND.NAKUM';
const adminPass = process.env.ADMIN_PASSWORD || '';

test.describe('Nakum Admin Pro E2E', () => {
  test.skip(!appUrl, 'Set APP_URL environment variable to run live Playwright tests.');

  test('login screen exposes autofill semantics and compact layout', async ({ page }) => {
    await page.goto(appUrl + '/admin/login.php');
    await expect(page.locator('form')).toHaveAttribute('autocomplete', 'on');
    await expect(page.locator('#username')).toHaveAttribute('autocomplete', 'username');
    await expect(page.locator('#password')).toHaveAttribute('autocomplete', 'current-password');
    await expect(page.locator('input[name="remember_me"]')).not.toBeChecked();
  });

  test('unauthenticated dashboard access redirects to login', async ({ page }) => {
    await page.goto(appUrl + '/admin/dashboard.php');
    await expect(page).toHaveURL(/\/admin\/login\.php/);
  });

  test('authenticated flow loads dashboard, command palette, and inner SaaS pages', async ({ page }) => {
    test.skip(!adminPass, 'Set ADMIN_PASSWORD environment variable for authenticated E2E flow.');
    await page.goto(appUrl + '/admin/login.php');
    await page.fill('#username', adminUser);
    await page.fill('#password', adminPass);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/admin\/dashboard\.php/);

    await page.keyboard.press('Control+k');
    await expect(page.locator('#adm-cmd-modal')).toBeVisible();
    await page.keyboard.press('Escape');

    for (const p of ['departments.php', 'courses.php', 'academic-years.php', 'subjects.php', 'syllabus.php', 'media.php', 'reports.php', 'security.php', 'settings.php']) {
      const resp = await page.goto(appUrl + '/admin/' + p);
      expect(resp.status()).toBe(200);
    }
  });
});
