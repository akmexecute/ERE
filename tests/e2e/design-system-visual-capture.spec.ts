import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

test.describe('ERE Premium Architectural Marketplace — Visual Regression & Responsive Screenshots', () => {
  const screenshotsDir = 'docs/reports/ui-ux/screenshots';
  const afterDir = 'docs/reports/ui-ux/reference-redesign/after';
  const brainDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/ui-ux';

  test.beforeAll(() => {
    if (!fs.existsSync(screenshotsDir)) {
      fs.mkdirSync(screenshotsDir, { recursive: true });
    }
    if (!fs.existsSync(afterDir)) {
      fs.mkdirSync(afterDir, { recursive: true });
    }
    try {
      if (!fs.existsSync(brainDir)) {
        fs.mkdirSync(brainDir, { recursive: true });
      }
    } catch (e) {
      // ignore
    }
  });

  async function snap(page: any, name: string) {
    await page.waitForTimeout(400);
    const p1 = `${screenshotsDir}/${name}.png`;
    await page.screenshot({ path: p1, fullPage: false });
    const pAfter = `${afterDir}/${name}.png`;
    await page.screenshot({ path: pAfter, fullPage: false });
    try {
      const p2 = `${brainDir}/${name}.png`;
      await page.screenshot({ path: p2, fullPage: false });
    } catch (e) {
      // ignore
    }
  }

  test('Capture Homepage at Desktop, Tablet, and Mobile viewports', async ({ page }) => {
    // 1. Desktop 1440px
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    await snap(page, 'homepage-desktop-1440');

    // 2. Tablet 768px
    await page.setViewportSize({ width: 768, height: 1024 });
    await snap(page, 'homepage-tablet-768');

    // 3. Mobile 390px
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'homepage-mobile-390');
  });

  test('Capture Property Listings Directory & Map Split Search', async ({ page }) => {
    // Desktop Listings
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/listings');
    await page.waitForLoadState('networkidle');
    await snap(page, 'listings-desktop-1440');

    // Mobile Listings
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'listings-mobile-390');

    // Desktop Split Search
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/search');
    await page.waitForLoadState('networkidle');
    await snap(page, 'search-split-desktop-1440');
  });

  test('Capture Stays and Developments Showcase', async ({ page }) => {
    // Stays Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/stays');
    await page.waitForLoadState('networkidle');
    await snap(page, 'stays-marketplace-desktop-1440');

    // Stays Mobile
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'stays-mobile-390');

    // Project Showcase Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/projects/bole-tower-residences');
    await page.waitForLoadState('networkidle');
    await snap(page, 'project-showcase-desktop-1440');
  });

  test('Capture Experiences Marketplace & Professionals Directory', async ({ page }) => {
    // Experiences Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/experiences');
    await page.waitForLoadState('networkidle');
    await snap(page, 'experiences-marketplace-desktop-1440');

    // Experiences Mobile
    await page.setViewportSize({ width: 390, height: 844 });
    await snap(page, 'experiences-mobile-390');

    // Professionals Directory Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/professionals');
    await page.waitForLoadState('networkidle');
    await snap(page, 'professionals-directory-desktop-1440');
  });

  test('Capture Financial Calculators, AVM & Recommendations', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Mortgage Calculator
    await page.goto('/calculators/mortgage');
    await page.waitForLoadState('networkidle');
    await snap(page, 'mortgage-calculator-desktop-1440');

    // AVM Calculator
    await page.goto('/valuation/calculate');
    await page.waitForLoadState('networkidle');
    await snap(page, 'avm-calculator-desktop-1440');

    // AI Recommendations
    await page.goto('/recommendations');
    await page.waitForLoadState('networkidle');
    await snap(page, 'recommendations-feed-desktop-1440');
  });

  test('Capture Authenticated Dashboards: User, Host, CRM, Portfolio Matrix', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Authenticate as Super Admin / User 1
    await page.goto('/dev-login/1');
    await page.waitForLoadState('networkidle');

    // User Dashboard
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'dashboard-user-desktop-1440');

    // Host Dashboard
    await page.goto('/host/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'host-dashboard-desktop-1440');

    // Agent CRM Pipeline
    await page.goto('/crm/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'crm-pipeline-desktop-1440');

    // Portfolio Matrix
    await page.goto('/portfolio/matrix');
    await page.waitForLoadState('networkidle');
    await snap(page, 'portfolio-matrix-desktop-1440');

    // Investor Portfolio
    await page.goto('/portfolio/investor');
    await page.waitForLoadState('networkidle');
    await snap(page, 'investor-portfolio-desktop-1440');
  });

  test('Capture Administration Center, AI Engine, Government Gateway, White-Label', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });

    // Authenticate as Super Admin / User 1
    await page.goto('/dev-login/1');
    await page.waitForLoadState('networkidle');

    // Admin Center
    await page.goto('/admin/dashboard');
    await page.waitForLoadState('networkidle');
    await snap(page, 'admin-center-desktop-1440');

    // AI Provider Management
    await page.goto('/admin/settings/ai-providers');
    await page.waitForLoadState('networkidle');
    await snap(page, 'ai-provider-admin-desktop-1440');

    // Government Gateway
    await page.goto('/admin/settings/government-gateway');
    await page.waitForLoadState('networkidle');
    await snap(page, 'government-gateway-desktop-1440');

    // White-Label Tenant Portal
    await page.goto('/portal/sunshine');
    await page.waitForLoadState('networkidle');
    await snap(page, 'white-label-portal-desktop-1440');
  });
});

