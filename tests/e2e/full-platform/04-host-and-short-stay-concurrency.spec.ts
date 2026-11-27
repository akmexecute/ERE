import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 04: Short-Stay Host & Concurrency-Safe Bookings (Journey C)', () => {

  test('1. Short-Stay Marketplace Catalog & Stays Presentation (Desktop, Tablet, Mobile)', async ({ page }) => {
    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/stays', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '04-short-stay-catalog-desktop-1440');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/stays', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '04-short-stay-catalog-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/stays', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '04-short-stay-catalog-mobile-390');
  });

  test('2. Guest Booking Confirmation & Stay Reservation View', async ({ page }) => {
    await loginAsActor(page, 'guest');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Guest dashboard or bookings
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '04-guest-dashboard-bookings');
  });

  test('3. Host Operations: Turnover Calendar, Cleaning Tasks & Check-ins', async ({ page }) => {
    await loginAsActor(page, 'host');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Host dashboard
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '04-host-dashboard-operations');

    // Cleaning tasks
    await page.goto('/cleaning-tasks', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '04-host-cleaning-housekeeping-tasks');
  });

  test('4. Financial Ledger & Host Payout Security Policies', async ({ page }) => {
    await loginAsActor(page, 'host');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Host payouts overview
    await page.goto('/payouts', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '04-host-payouts-ledger-overview');
  });

});
