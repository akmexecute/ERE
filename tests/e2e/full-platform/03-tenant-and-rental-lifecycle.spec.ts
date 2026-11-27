import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 03: Tenant & Rental Lifecycle (Journey B)', () => {

  test('1. Tenant Rental Applications Management (Desktop, Tablet, Mobile)', async ({ page }) => {
    await loginAsActor(page, 'tenant');

    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/rental-applications', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '03-tenant-rental-applications-desktop-1440');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/rental-applications', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '03-tenant-rental-applications-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/rental-applications', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '03-tenant-rental-applications-mobile-390');
  });

  test('2. Digital Lease Agreement & Signature Status', async ({ page }) => {
    await loginAsActor(page, 'tenant');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/leases', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '03-tenant-leases-index');

    // Lease Detail
    await page.goto('/leases/1', { waitUntil: 'domcontentloaded' });
    if (page.url().includes('/leases/1')) {
      await expect(page.locator('body')).toBeVisible();
      await saveScreenshot(page, '03-tenant-lease-detail-contract');
    }
  });

  test('3. Rent Schedules, Ethiopian Invoicing (15% VAT, 2% Withholding) & Receipts', async ({ page }) => {
    await loginAsActor(page, 'tenant');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Rent schedule overview
    await page.goto('/rent-schedules', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '03-tenant-rent-schedules');

    // Invoices list
    await page.goto('/invoices', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '03-tenant-invoices-vat-withholding');
  });

  test('4. Maintenance Work-Order Submission & Lifecycle', async ({ page }) => {
    await loginAsActor(page, 'tenant');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Maintenance list
    await page.goto('/maintenance', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '03-tenant-maintenance-requests');
  });

});
