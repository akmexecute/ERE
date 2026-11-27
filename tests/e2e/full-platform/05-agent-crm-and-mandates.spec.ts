import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 05: Real Estate Agent CRM, Mandates & Hierarchy (Journey D)', () => {

  test('1. Agent CRM Leads Dashboard & Pipeline Stages (Desktop, Tablet, Mobile)', async ({ page }) => {
    await loginAsActor(page, 'agent');

    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/crm/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agent-crm-dashboard-desktop-1440');

    // Leads Kanban or table
    await page.goto('/crm/leads', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agent-crm-leads-pipeline');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/crm/dashboard', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '05-agent-crm-dashboard-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/crm/dashboard', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '05-agent-crm-dashboard-mobile-390');
  });

  test('2. Agency & Branch Governance Hierarchy', async ({ page }) => {
    await loginAsActor(page, 'manager');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Branch management
    await page.goto('/company/branches', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agency-branches-directory');

    // Members list
    await page.goto('/company/members', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agency-roster-members');
  });

  test('3. Commission Calculation Splits & Settlements', async ({ page }) => {
    await loginAsActor(page, 'manager');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/company/commissions', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agency-commissions-ledger');
  });

  test('4. Agent Monetization & Subscription Tiers', async ({ page }) => {
    await loginAsActor(page, 'agent');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/subscriptions', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '05-agent-subscription-plans');
  });

});
