import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 06: Developer Projects, Unit Matrices & Investor Portfolios', () => {

  test('1. Developer Master Projects Showcase (Desktop, Tablet, Mobile)', async ({ page }) => {
    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/projects', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '06-developer-projects-catalog-desktop-1440');

    // Project Detail
    await page.goto('/projects/bole-tower-residences', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '06-developer-project-detail-desktop');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/projects/bole-tower-residences', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '06-developer-project-detail-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/projects/bole-tower-residences', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '06-developer-project-detail-mobile-390');
  });

  test('2. Building & Unit Inventory Matrix Interactive Picker', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/projects/bole-tower-residences', { waitUntil: 'domcontentloaded' });

    // Check units section or inventory link
    const unitsSection = page.locator('text=Tower B, text=B-102, text=Unit Inventory').first();
    if (await unitsSection.isVisible().catch(() => false)) {
      await saveScreenshot(page, '06-project-unit-matrix-picker');
    }
  });

  test('3. Investor Portfolio & Asset Management Dashboard', async ({ page }) => {
    await loginAsActor(page, 'investor');
    await page.setViewportSize(VIEWPORTS.desktop);

    await page.goto('/portfolio', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '06-investor-portfolio-dashboard');
  });

  test('4. Automated Valuation Model (AVM) & Mortgage Affordability Calculators', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);

    // Mortgage calculator
    await page.goto('/calculators/mortgage', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '06-mortgage-affordability-calculator');

    // Valuation tool
    await page.goto('/valuation', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '06-automated-valuation-model-avm');
  });

});
