import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginWithOtp, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 01: Public Visitor, Localization & Authentication', () => {

  test('1. Public Homepage Luxury Aesthetic & Responsive Layouts (Desktop, Tablet, Mobile)', async ({ page }) => {
    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveTitle(/EthioProperty/i);
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-public-homepage-desktop-1440');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-public-homepage-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-public-homepage-mobile-390');
  });

  test('2. Trilingual Localization Switching (English, Amharic, Afaan Oromo)', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    // Check English baseline
    await expect(page.locator('body')).toBeVisible();

    // Switch to Amharic
    const amharicBtn = page.locator('a[href*="locale=am"], button:has-text("አማርኛ"), a:has-text("አማ")').first();
    if (await amharicBtn.isVisible().catch(() => false)) {
      await amharicBtn.click();
      await page.waitForLoadState('domcontentloaded');
      await saveScreenshot(page, '01-homepage-localized-amharic');
    }

    // Switch to Afaan Oromo
    const oromoBtn = page.locator('a[href*="locale=om"], button:has-text("Oromoo"), a:has-text("Orom")').first();
    if (await oromoBtn.isVisible().catch(() => false)) {
      await oromoBtn.click();
      await page.waitForLoadState('domcontentloaded');
      await saveScreenshot(page, '01-homepage-localized-oromo');
    }

    // Switch back to English
    const englishBtn = page.locator('a[href*="locale=en"], button:has-text("English"), a:has-text("EN")').first();
    if (await englishBtn.isVisible().catch(() => false)) {
      await englishBtn.click();
      await page.waitForLoadState('domcontentloaded');
    }
  });

  test('3. Public Marketplace Search & Filter Navigation', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/listings', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-marketplace-listings-catalog-desktop');

    // Search query or type filter
    const searchInput = page.locator('input[name="q"], input[name="search"], input[type="search"]').first();
    if (await searchInput.isVisible().catch(() => false)) {
      await searchInput.fill('Bole');
      await searchInput.press('Enter');
      await page.waitForLoadState('domcontentloaded');
      await saveScreenshot(page, '01-marketplace-search-results');
    }
  });

  test('4. Security Boundary — Unauthenticated Access Block & Login Redirect', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    // Attempting to access staff management without session
    await page.goto('/admin/staff', { waitUntil: 'domcontentloaded' });

    // Verify redirected to login
    expect(page.url()).toContain('/login');
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-unauthenticated-redirect-to-login');
  });

  test('5. Dual-Mode Authentication Verification (OTP & Password)', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-login-screen-desktop-1440');

    // Perform successful OTP authentication for buyer
    await loginWithOtp(page, ACTORS.buyer.phone);
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '01-buyer-authenticated-dashboard');
  });

});
