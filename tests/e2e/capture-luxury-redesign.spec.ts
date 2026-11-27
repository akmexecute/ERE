import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

test.describe('EthioProperty Luxury Hybrid 3D/2D Redesign — Multi-Viewport Visual Evidence', () => {
  const localOutputDir = 'docs/reports/ui-ux/screenshots/hybrid-3d-2d';
  const brainOutputDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/hybrid-3d-2d';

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
      if (window.
         && window.Alpine.store('theme')) {
        const current = window.Alpine.store('theme').mode;
        if (current !== targetTheme) {
          window.Alpine.store('theme').toggle();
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
    await page.waitForTimeout(400);
  }

  const viewports = [
    { name: 'desktop-1280', width: 1280, height: 800 },
    { name: 'tablet-768', width: 768, height: 1024 },
    { name: 'mobile-360', width: 360, height: 780 },
  ];

  test('Homepage 3D Hero & Curated Sections across viewports & themes', async ({ page }) => {
    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/');
      await page.waitForLoadState('domcontentloaded');

      // 1. Dark theme (default)
      await setTheme(page, 'dark');
      await takeSnap(page, `home-${vp.name}-dark`);

      // 2. Light theme
      await setTheme(page, 'light');
      await takeSnap(page, `home-${vp.name}-light`);
    }
  });

  test('Listings & Search Split View across viewports & themes', async ({ page }) => {
    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/listings');
      await page.waitForLoadState('domcontentloaded');

      // 1. Dark theme
      await setTheme(page, 'dark');
      await takeSnap(page, `listings-${vp.name}-dark`);

      // 2. Light theme
      await setTheme(page, 'light');
      await takeSnap(page, `listings-${vp.name}-light`);
    }
  });

  test('Property Detail View across viewports & themes', async ({ page }) => {
    const slug = 'bole-atlas-executive-3-bedroom-apartment-for-rent';
    const detailUrl = `/listings/${slug}`;

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(detailUrl);
      await page.waitForLoadState('domcontentloaded');

      // 1. Dark theme
      await setTheme(page, 'dark');
      await takeSnap(page, `detail-${vp.name}-dark`);

      // 2. Light theme
      await setTheme(page, 'light');
      await takeSnap(page, `detail-${vp.name}-light`);
    }
  });

  test('Authentication & Login Page across viewports & themes', async ({ page }) => {
    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/login');
      await page.waitForLoadState('domcontentloaded');

      // 1. Dark theme
      await setTheme(page, 'dark');
      await takeSnap(page, `login-${vp.name}-dark`);

      // 2. Light theme
      await setTheme(page, 'light');
      await takeSnap(page, `login-${vp.name}-light`);
    }
  });
});

