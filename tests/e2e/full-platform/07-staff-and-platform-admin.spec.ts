import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 07: Staff Governance & Platform Administration (Journey E)', () => {

  test('1. Staff Management Directory & Operational KPIs (Desktop, Tablet, Mobile)', async ({ page }) => {
    await loginAsActor(page, 'admin');

    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/admin/staff', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveTitle(/Staff Management/i);
    await expect(page.locator('text=Total Staff')).toBeVisible();
    await saveScreenshot(page, '07-staff-management-directory-desktop-1440');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/admin/staff', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '07-staff-management-directory-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/admin/staff', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '07-staff-management-directory-mobile-390');
  });

  test('2. Staff Account Provisioning Form with Mandatory 24-hr Policy Enforcement', async ({ page }) => {
    await loginAsActor(page, 'admin');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/admin/staff/create', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveTitle(/Invite Staff Member|Provision New Staff/i);
    await expect(page.locator('text=Direct Temporary Password Handover').first()).toBeVisible();
    await expect(page.locator('text=24 hours').first()).toBeVisible();
    await saveScreenshot(page, '07-staff-provisioning-form-24h-policy');
  });

  test('3. Listing Moderation Queue & Content Governance', async ({ page }) => {
    await loginAsActor(page, 'moderator');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/admin/moderation/listings', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '07-staff-listing-moderation-queue');
  });

  test('4. Identity & Property Verification Queue', async ({ page }) => {
    await loginAsActor(page, 'officer');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/admin/verifications', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '07-staff-verification-queue');
  });

  test('5. Platform Audit Logs & Security Observability', async ({ page }) => {
    await loginAsActor(page, 'admin');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/admin/audit-logs', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '07-platform-audit-logs-immutable-trail');
  });

});
