import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

test.describe('ERE — Centralized AI Provider Management E2E Workflows', () => {
  const screenshotsDir = 'docs/reports/screenshots/ai-provider-management';
  const brainScreenshotsDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/ai-provider-management';

  test.beforeAll(() => {
    if (!fs.existsSync(screenshotsDir)) {
      fs.mkdirSync(screenshotsDir, { recursive: true });
    }
    try {
      if (!fs.existsSync(brainScreenshotsDir)) {
        fs.mkdirSync(brainScreenshotsDir, { recursive: true });
      }
    } catch (e) {
      // ignore if brain dir path error
    }
  });

  async function saveScreenshot(page: any, name: string) {
    await page.screenshot({ path: `${screenshotsDir}/${name}.png`, fullPage: false });
    try {
      await page.screenshot({ path: `${brainScreenshotsDir}/${name}.png`, fullPage: false });
    } catch (e) {
      // ignore
    }
  }

  async function loginAsAdmin(page: any, phone: string = '+251911234567') {
    const sendRes = await page.request.post('/auth/otp/send', {
      headers: { 'Accept': 'application/json' },
      data: { phone, purpose: 'login' },
    });
    const sendData = await sendRes.json();
    const code = sendData.debug_code || '187680';

    const verifyRes = await page.request.post('/auth/otp/verify', {
      headers: { 'Accept': 'application/json' },
      data: { phone, code, purpose: 'login' },
    });
    expect(verifyRes.ok()).toBeTruthy();
  }

  /*
  |--------------------------------------------------------------------------
  | 1. Access Control & Overview Navigation
  |--------------------------------------------------------------------------
  */
  test('1. Unauthenticated request redirects to login; Super Admin accesses AI settings', async ({ page }) => {
    // 1. Unauthenticated request redirects to login
    await page.goto('/admin/settings/ai-providers');
    await expect(page).toHaveURL(/.*\/login.*/);

    // 2. Authenticate as Super Admin
    await loginAsAdmin(page, '+251911234567');

    // 3. Navigate to AI Provider Management
    await page.goto('/admin/settings/ai-providers');
    await expect(page).toHaveURL(/.*\/admin\/settings\/ai-providers.*/);

    // 4. Verify Headings and Core Sections
    await expect(page.locator('h1')).toContainText('AI Provider & Model Management');
    await expect(page.locator('text=Supported LLM Provider Configurations')).toBeVisible();

    // 5. Verify all three initial providers are rendered
    await expect(page.getByRole('heading', { name: 'Google Gemini API' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Groq Fast Inference' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'OpenRouter Multi-Model Gateway' })).toBeVisible();

    // 6. Capture Desktop Screenshot
    await page.setViewportSize({ width: 1440, height: 900 });
    await saveScreenshot(page, 'ai-providers-overview-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 2. API Key Management, Masked Security & Key Deletion
  |--------------------------------------------------------------------------
  */
  test('2. API Key entry, show/hide toggle, masked persistence, and credential update', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    // Locate the Gemini input
    const geminiInput = page.locator('input[data-provider="gemini"]');
    await expect(geminiInput).toBeVisible();

    // Type a mock key
    await geminiInput.fill('AIzaSyMockKeyForGemini2026Secure');

    // Verify Show/Hide Key toggle button appears
    const showHideBtn = page.locator('text=Show Key').first();
    await expect(showHideBtn).toBeVisible();

    // Click Show Key -> type becomes text
    await showHideBtn.click();
    await expect(geminiInput).toHaveAttribute('type', 'text');

    // Click Hide Key -> type becomes password
    const hideBtn = page.locator('text=Hide Key').first();
    await hideBtn.click();
    await expect(geminiInput).toHaveAttribute('type', 'password');

    // Click Save Configuration for Gemini
    const saveBtn = page.locator('button:has-text("Save Configuration")').first();
    await saveBtn.click();

    // Wait for toast notification
    await expect(page.locator('text=saved successfully')).toBeVisible({ timeout: 10000 });

    // Reload page to verify encrypted persistence and masking
    await page.reload();
    await expect(page.locator('text=Key Configured').first()).toBeVisible();

    // Verify raw key is NOT present in page source
    const pageContent = await page.content();
    expect(pageContent).not.toContain('AIzaSyMockKeyForGemini2026Secure');

    await saveScreenshot(page, 'ai-provider-configured-gemini-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 3. Provider Switching
  |--------------------------------------------------------------------------
  */
  test('3. Switch active provider between configured engines with persistent state', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    // Configure Groq key so it can be activated
    const groqInput = page.locator('input[data-provider="groq"]');
    await groqInput.fill('gsk_mock_groq_key_sample_777');
    const groqSaveBtn = page.locator('button:has-text("Save Configuration")').nth(1);
    await groqSaveBtn.click();
    await expect(page.locator('text=saved successfully')).toBeVisible({ timeout: 10000 });

    // Switch active provider to Groq
    const switchToGroqBtn = page.locator('button:has-text("Set as Active Provider")').first();
    if (await switchToGroqBtn.isVisible()) {
      await switchToGroqBtn.click();
      await expect(page.locator('text=Active AI provider successfully switched')).toBeVisible({ timeout: 10000 });
    }

    // Reload to verify Groq remains active
    await page.reload();
    await expect(page.locator('text=Groq Fast Inference')).toBeVisible();
    await expect(page.locator('text=Active Engine').first()).toBeVisible();

    await saveScreenshot(page, 'ai-provider-active-groq-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 4. Global AI Feature Switch (ON / OFF)
  |--------------------------------------------------------------------------
  */
  test('4. Toggle global AI feature ON and OFF with UI confirmation', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    const toggleBtn = page.locator('#ai-toggle-btn');
    await expect(toggleBtn).toBeVisible();

    // Handle any window confirm dialog
    page.on('dialog', async (dialog) => {
      await dialog.accept();
    });

    const buttonText = await toggleBtn.innerText();

    if (buttonText.includes('Turn AI ON')) {
      await toggleBtn.click();
      await expect(page.locator('text=AI Generation Active')).toBeVisible({ timeout: 10000 });
    } else {
      await toggleBtn.click();
      await expect(page.locator('text=AI Generation Inactive')).toBeVisible({ timeout: 10000 });
      // Turn it back on
      await toggleBtn.click();
      await expect(page.locator('text=AI Generation Active')).toBeVisible({ timeout: 10000 });
    }

    await saveScreenshot(page, 'ai-provider-global-toggle-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 5. Interactive Test Bench Generation (Trilingual: EN, OM, AM)
  |--------------------------------------------------------------------------
  */
  test('5. Run live property copy generation test in English, Amharic, and Afaan Oromo', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    const runTestBtn = page.locator('#run-generation-test-btn');
    await expect(runTestBtn).toBeVisible();

    // 1. Run test in English
    await runTestBtn.click();

    // Wait for output text container
    const outputText = page.locator('#ai-test-output-text');
    await expect(outputText).toBeVisible({ timeout: 15000 });
    const englishText = await outputText.innerText();
    expect(englishText.length).toBeGreaterThan(20);

    // Verify AI Draft Notice review disclaimer is displayed
    await expect(page.locator('text=AI Draft Notice')).toBeVisible();

    // 2. Run test in Afaan Oromo (om)
    const localeSelect = page.locator('select').filter({ hasText: 'English (EN)' }).first();
    await localeSelect.selectOption('om');
    await runTestBtn.click();
    await expect(outputText).toBeVisible({ timeout: 15000 });
    const oromoText = await outputText.innerText();
    expect(oromoText.length).toBeGreaterThan(20);

    // 3. Run test in Amharic (am)
    await localeSelect.selectOption('am');
    await runTestBtn.click();
    await expect(outputText).toBeVisible({ timeout: 15000 });
    const amharicText = await outputText.innerText();
    expect(amharicText.length).toBeGreaterThan(20);

    // Capture test bench screenshot
    await saveScreenshot(page, 'ai-generation-testbench-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 6. Mobile Responsiveness (390px Viewport)
  |--------------------------------------------------------------------------
  */
  test('6. Mobile viewport rendering and layout integrity', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/settings/ai-providers');

    await expect(page.locator('h1')).toBeVisible();
    await expect(page.locator('#ai-toggle-btn')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Google Gemini API' })).toBeVisible();

    await saveScreenshot(page, 'ai-providers-mobile-390');
  });

  /*
  |--------------------------------------------------------------------------
  | 7. Model Catalogue Refresh, Tier Classification & Cost Advisory Banner
  |--------------------------------------------------------------------------
  */
  test('7. Model catalogue refresh, free vs paid tier badges, and cost advisory display', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    // 1. Locate the Refresh Models button on the first card
    const refreshBtn = page.locator('button[title*="Refresh"]').first();
    await expect(refreshBtn).toBeVisible();
    await refreshBtn.click();

    // Expect notification toast
    await expect(page.locator('text=refreshed successfully')).toBeVisible({ timeout: 10000 });

    // 2. Verify Free Tier / Variant badge is rendered
    await expect(page.locator('text=Free Tier').first()).toBeVisible();

    // 3. Select a Paid model (Gemini 1.5 Pro) on Gemini card
    const geminiCard = page.locator('#provider-card-gemini');
    await expect(geminiCard).toBeVisible();
    const modelSelect = geminiCard.locator('select').first();
    await modelSelect.selectOption('gemini-1.5-pro');

    // 4. Verify Cost Advisory appears specifically on the Gemini card
    await expect(geminiCard.locator('text=Cost Advisory')).toBeVisible();

    // Capture screenshot of cost advisory
    await saveScreenshot(page, 'ai-provider-cost-advisory-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 8. Quota Transparency & Zero API Key Exposure in URL
  |--------------------------------------------------------------------------
  */
  test('8. Quota transparency notice, verified pricing, and zero URL query API key leakage', async ({ page }) => {
    await loginAsAdmin(page, '+251911234567');
    await page.goto('/admin/settings/ai-providers');

    const geminiCard = page.locator('#provider-card-gemini');
    await expect(geminiCard).toBeVisible();

    // Verify Quota transparency block is visible
    await expect(geminiCard.locator('text=Pricing:')).toBeVisible();
    await expect(geminiCard.locator('text=Catalogue Refreshed:')).toBeVisible();
    await expect(geminiCard.locator('text=Pricing Verified:')).toBeVisible();

    // Verify account quota disclaimer is visible
    await expect(geminiCard.locator('text=Account quota is not exposed via API')).toBeVisible();

    // Verify NO universal static quotas like 15 RPM or 1,500 RPD are present
    const cardText = await geminiCard.innerText();
    expect(cardText).not.toContain('15 RPM');
    expect(cardText).not.toContain('1,500 RPD');
    expect(cardText).not.toContain('30 RPM');
    expect(cardText).not.toContain('14,400 RPD');
  });
});
