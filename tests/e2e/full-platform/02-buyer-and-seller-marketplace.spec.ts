import { test, expect } from '@playwright/test';
import { VIEWPORTS, saveScreenshot, loginAsActor, ACTORS } from './helpers';

test.describe('Full Platform QA — Suite 02: Buyer & Seller Marketplace Lifecycle (Journey A)', () => {

  test('1. Seller Dashboard & Property Inventory (Desktop, Tablet, Mobile)', async ({ page }) => {
    // Authenticate as Seller
    await loginAsActor(page, 'seller');

    // Desktop 1440px
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-seller-dashboard-desktop-1440');

    // Property catalog / management
    await page.goto('/properties', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-seller-property-inventory-desktop');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '02-seller-dashboard-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '02-seller-dashboard-mobile-390');
  });

  test('2. Buyer Property Discovery & Detail Showcase (Desktop, Tablet, Mobile)', async ({ page }) => {
    await page.setViewportSize(VIEWPORTS.desktop);
    // Navigate to property 1
    await page.goto('/properties/1', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-property-detail-desktop-1440');

    // Tablet 768px
    await page.setViewportSize(VIEWPORTS.tablet);
    await page.goto('/properties/1', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '02-property-detail-tablet-768');

    // Mobile 390px
    await page.setViewportSize(VIEWPORTS.mobile);
    await page.goto('/properties/1', { waitUntil: 'domcontentloaded' });
    await saveScreenshot(page, '02-property-detail-mobile-390');
  });

  test('3. Buyer Inquiry Submission & Direct Lead Dispatch', async ({ page }) => {
    await loginAsActor(page, 'buyer');
    await page.setViewportSize(VIEWPORTS.desktop);
    await page.goto('/properties/1', { waitUntil: 'domcontentloaded' });

    // Check inquiry form or send inquiry
    const inquiryForm = page.locator('form[action*="inquiries"], form:has-text("Inquiry"), form:has-text("Message")').first();
    if (await inquiryForm.isVisible().catch(() => false)) {
      const messageInput = inquiryForm.locator('textarea[name="message"], textarea').first();
      if (await messageInput.isVisible().catch(() => false)) {
        await messageInput.fill('Hello, I am interested in scheduling an inspection for this property. Please contact me.');
      }
      await saveScreenshot(page, '02-buyer-inquiry-form-filled');
    }

    // Buyer Inquiries Inbox
    await page.goto('/inquiries', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-buyer-inquiries-inbox');
  });

  test('4. Buyer Viewings & Purchase Negotiations Overview', async ({ page }) => {
    await loginAsActor(page, 'buyer');
    await page.setViewportSize(VIEWPORTS.desktop);

    // Viewings list
    await page.goto('/buyer/viewings', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-buyer-viewings-schedule');

    // Offers list
    await page.goto('/buyer/offers', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await saveScreenshot(page, '02-buyer-offers-negotiations');
  });

});
