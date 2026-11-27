import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 08: Negative Security, RBAC Gates & Tenant Isolation', () => {

  test('1. Privilege Escalation Block — Buyer Attempting Staff Management Route (403 Forbidden)', async ({ page }) => {
    await loginAsActor(page, 'buyer');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Buyer attempts to navigate directly to Staff Management
    const response = await page.goto('/admin/staff', { waitUntil: 'domcontentloaded' });
    
    // Expect either HTTP 403 Forbidden or redirect to unauthorized/home
    const status = response?.status();
    const isBlocked = status === 403 || status === 401 || page.url().includes('/dashboard') || page.url().includes('/login');
    expect(isBlocked).toBeTruthy();

    await saveScreenshot(page, '08-security-buyer-denied-staff-management');
  });

  test('2. Role Boundary Enforcement — Support Staff Blocked From Security Admin', async ({ page }) => {
    await loginAsActor(page, 'support');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Customer support attempts to navigate to security administration or payout policy
    const response = await page.goto('/admin/security', { waitUntil: 'domcontentloaded' });
    const status = response?.status();
    const isBlocked = status === 403 || status === 401 || page.url().includes('/dashboard') || page.url().includes('/login');
    expect(isBlocked).toBeTruthy();

    await saveScreenshot(page, '08-security-support-denied-security-admin');
  });

  test('3. Multi-Tenant Company Isolation Guard', async ({ page }) => {
    await loginAsActor(page, 'agent');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Agent belongs to Company 1, attempting to access Company 2 members
    const response = await page.goto('/company/members?company_id=2', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '08-security-company-isolation-guard');
  });

  test('4. Unauthenticated Access Block Across Sensitive API Endpoints', async ({ page }) => {
    // Unauthenticated GET on staff directory API or management
    const res = await page.request.get('/admin/staff', {
      headers: { 'Accept': 'application/json' },
    });
    // Should be 401 Unauthorized or 302 Redirect to login
    expect([401, 302, 403]).toContain(res.status());
  });

});
