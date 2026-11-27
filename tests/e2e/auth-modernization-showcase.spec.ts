import { test, expect } from '@playwright/test';
import * as fs from 'fs';

test.describe('ERE Authentication Modernization — Split-Screen Visual Verification', () => {
  const localOutputDir = 'docs/reports/ui-ux/screenshots/auth-modernization';
  const brainOutputDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/auth-modernization';

  const viewports = [
    { name: 'desktop-1440', width: 1440, height: 900 },
    { name: 'tablet-768', width: 768, height: 1024 },
    { name: 'mobile-390', width: 390, height: 844 },
  ];

  test.beforeAll(() => {
    if (!fs.existsSync(localOutputDir)) {
      fs.mkdirSync(localOutputDir, { recursive: true });
    }
    try {
      if (!fs.existsSync(brainOutputDir)) {
        fs.mkdirSync(brainOutputDir, { recursive: true });
      }
    } catch (e) {
      // ignore
    }
  });

  async function takeSnap(page: any, filename: string) {
    await page.waitForTimeout(600);
    const p1 = `${localOutputDir}/${filename}.png`;
    await page.screenshot({ path: p1, fullPage: false });
    try {
      const p2 = `${brainOutputDir}/${filename}.png`;
      await page.screenshot({ path: p2, fullPage: false });
    } catch (e) {
      // ignore
    }
  }

  async function setTheme(page: any, theme: 'dark' | 'light') {
    await page.evaluate((targetTheme: string) => {
      if ((window as any).Alpine && (window as any).Alpine.store('theme')) {
        const current = (window as any).Alpine.store('theme').mode;
        if (current !== targetTheme) {
          (window as any).Alpine.store('theme').toggle();
        }
      } else {
        document.documentElement.setAttribute('data-theme', targetTheme);
        if (targetTheme === 'light') {
          document.documentElement.classList.add('light');
          document.documentElement.classList.remove('dark');
        } else {
          document.documentElement.classList.add('dark');
          document.documentElement.classList.remove('light');
        }
      }
    }, theme);
    await page.waitForTimeout(200);
  }

  test('1. OTP Mode Split-Screen Login across viewports & themes', async ({ page }) => {
    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/login');
      await page.waitForLoadState('domcontentloaded');

      await expect(page.locator('body')).toContainText('Unified Real Estate Account');
      await setTheme(page, 'dark');
      await takeSnap(page, `login-otp-${vp.name}-dark`);

      await setTheme(page, 'light');
      await takeSnap(page, `login-otp-${vp.name}-light`);
    }
  });

  test('2. Super Admin views and switches to Password Authentication Mode', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Login as Super Admin via dev-login
    await page.goto('/dev-login/1?redirect=/admin/settings/authentication');
    await page.waitForLoadState('domcontentloaded');

    await expect(page).toHaveURL(/.*\/admin\/settings\/authentication/);
    await expect(page.locator('body')).toContainText('Authentication Settings & Mode Governance');
    await expect(page.locator('body')).toContainText('Option A — OTP Login');
    await expect(page.locator('body')).toContainText('Option B — Normal Login');

    await takeSnap(page, 'admin-auth-settings-desktop-1440');

    // Click Option B to select password mode
    const passwordRadio = page.locator('input[type="radio"][value="password"]');
    await passwordRadio.check();

    // Click Save Authentication Mode button
    const saveBtn = page.getByRole('button', { name: /Save Authentication Mode/i });
    await saveBtn.click();

    // Confirm in modal
    const confirmBtn = page.getByRole('button', { name: /Yes, Apply Changes/i });
    await confirmBtn.waitFor({ state: 'visible', timeout: 5000 });
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      confirmBtn.click(),
    ]);

    await expect(page.locator('body')).toContainText('Configuration Saved');
    await takeSnap(page, 'admin-auth-settings-saved-password-mode');
  });

  test('3. Password Mode Split-Screen Login across viewports', async ({ page }) => {
    // Clear cookies to ensure unauthenticated guest view
    await page.context().clearCookies();

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/login');
      await page.waitForLoadState('domcontentloaded');

      await expect(page.locator('body')).toContainText('Welcome back!');
      await expect(page.locator('body')).toContainText('Remember me');
      await expect(page.locator('input[name="email"]')).toBeVisible();
      await expect(page.locator('input[name="password"]')).toBeVisible();

      await setTheme(page, 'dark');
      await takeSnap(page, `login-password-${vp.name}-dark`);

      await setTheme(page, 'light');
      await takeSnap(page, `login-password-${vp.name}-light`);
    }
  });

  test('4. Registration and Forgot Password Split-Screen Pages', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Register Page
    await page.goto('/register');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Create Account');
    await takeSnap(page, 'register-split-screen-desktop');

    // Forgot Password Page
    await page.goto('/forgot-password');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Reset Password');
    await takeSnap(page, 'forgot-password-split-screen-desktop');

    // Restore OTP mode via Admin interface
    await page.goto('/dev-login/1?redirect=/admin/settings/authentication');
    await page.waitForLoadState('domcontentloaded');
    const otpRadio = page.locator('input[type="radio"][value="otp"]');
    await otpRadio.check();
    const saveBtn = page.getByRole('button', { name: /Save Authentication Mode/i });
    await saveBtn.click();
    const confirmBtn = page.getByRole('button', { name: /Yes, Apply Changes/i });
    await confirmBtn.waitFor({ state: 'visible', timeout: 5000 });
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      confirmBtn.click(),
    ]);
  });
});
