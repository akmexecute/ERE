import { test } from '@playwright/test';
import * as fs from 'fs';

test.describe('Capture Baseline (Before) Screenshots for Remaining Pages', () => {
  const beforeDir = 'docs/reports/ui-ux/remaining-pages/before';

  test.beforeAll(() => {
    if (!fs.existsSync(beforeDir)) {
      fs.mkdirSync(beforeDir, { recursive: true });
    }
  });

  async function snap(page: any, name: string) {
    await page.waitForTimeout(500);
    await page.screenshot({ path: `${beforeDir}/${name}.png`, fullPage: false });
  }

  test('Capture Unauthenticated Views: Login & Auth Wizard', async ({ page }) => {
    // 1. Login Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/login');
    await page.waitForLoadState('networkidle');
    await snap(page, 'auth-login-desktop-1440');

    // 2. Login Tablet
    await page.setViewportSize({ width: 768, height: 1024 });
    await snap(page, 'auth-login-tablet-768');

    // 3. Login Mobile
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'auth-login-mobile-390');
  });

  test('Capture Authenticated Workspaces & Dashboards', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Authenticate as Super Admin / User 1
    await page.goto('/dev-login/1');
    await page.waitForLoadState('networkidle');

    // Group B: User Personal Workspace
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'user-dashboard-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'user-dashboard-mobile-390');

    // Group C: Seller Dashboard
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/seller/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'seller-dashboard-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'seller-dashboard-mobile-390');

    // Group C: Listing Creation Wizard
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/listings/create');
    await page.waitForLoadState('networkidle');
    await snap(page, 'listing-wizard-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'listing-wizard-mobile-390');

    // Group D: Agent CRM
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/crm/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'agent-crm-desktop-1440');

    // Group E: Host Operations
    await page.goto('/host/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'host-dashboard-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'host-dashboard-mobile-390');

    // Group G: Enterprise Portfolio
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/portfolio/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'portfolio-dashboard-desktop-1440');

    // Group G: Multi-Unit Portfolio Matrix
    await page.goto('/portfolio/matrix');
    await page.waitForLoadState('networkidle');
    await snap(page, 'portfolio-matrix-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'portfolio-matrix-mobile-390');

    // Group H: Unified Checkout & Host Payouts
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/payments/checkout');
    await page.waitForLoadState('networkidle');
    await snap(page, 'payments-checkout-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'payments-checkout-mobile-390');

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/payments/payouts');
    await page.waitForLoadState('networkidle');
    await snap(page, 'payments-payouts-desktop-1440');

    // Group I: Investor Portfolio & AVM Calculator
    await page.goto('/portfolio/investor');
    await page.waitForLoadState('networkidle');
    await snap(page, 'investor-portfolio-desktop-1440');

    await page.goto('/valuation/calculate');
    await page.waitForLoadState('networkidle');
    await snap(page, 'avm-calculator-desktop-1440');

    // Group J & K: Admin Center, AI Engine, Government Gateway, RBAC
    await page.goto('/admin/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'admin-dashboard-desktop-1440');
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'admin-dashboard-mobile-390');

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/admin/settings/ai-providers');
    await page.waitForLoadState('networkidle');
    await snap(page, 'ai-providers-desktop-1440');

    await page.goto('/admin/settings/government-gateway');
    await page.waitForLoadState('networkidle');
    await snap(page, 'government-gateway-desktop-1440');

    await page.goto('/admin/rbac');
    await page.waitForLoadState('networkidle');
    await snap(page, 'rbac-workbench-desktop-1440');
  });
});

