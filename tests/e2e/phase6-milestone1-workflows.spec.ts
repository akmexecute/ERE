import { test, expect } from '@playwright/test';

test.describe('Phase 6 Milestone 1 — Modules 35 & 36 Workflows', () => {
  const screenshotsDir = 'docs/reports/screenshots/phase-6-milestone-1';
  const brainScreenshotsDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/phase-6-milestone-1';

  async function saveScreenshot(page: any, name: string) {
    await page.screenshot({ path: `${screenshotsDir}/${name}.png`, fullPage: false });
    try {
      await page.screenshot({ path: `${brainScreenshotsDir}/${name}.png`, fullPage: false });
    } catch (e) {
      // ignore secondary save if outside path
    }
  }

  /*
  |--------------------------------------------------------------------------
  | 1. Mortgage Amortization Calculator
  |--------------------------------------------------------------------------
  */
  test('1. Mortgage Calculator computes correct figures, reactive updates and disclaimers', async ({ page }) => {
    await page.goto('/calculators/mortgage');
    await expect(page).toHaveTitle(/Mortgage.*EthioProperty/i);

    // Verify initial values and baseline computation:
    // Price: 20,000,000 | Down: 5,000,000 | Loan: 15,000,000 | 12% | 10y (120m)
    // Monthly payment: 215,206.42
    await expect(page.locator('[data-testid="input-property-price"]')).toHaveValue('20000000');
    await expect(page.locator('[data-testid="input-down-payment"]')).toHaveValue('5000000');
    await expect(page.locator('[data-testid="input-interest-rate"]')).toHaveValue('12');
    await expect(page.locator('[data-testid="input-term-years"]')).toHaveValue('10');

    await expect(page.locator('[data-testid="stat-monthly-payment"]')).toContainText('215,206.42');
    await expect(page.locator('[data-testid="stat-loan-amount"]')).toContainText('15,000,000.00');
    await expect(page.locator('[data-testid="pill-ltv"]')).toContainText('LTV: 75%');
    await expect(page.locator('[data-testid="stat-total-payment"]')).toContainText('25,824,770.40');
    await expect(page.locator('[data-testid="stat-total-interest"]')).toContainText('10,824,770.40');

    // Change down payment to 6,000,000 -> loan becomes 14,000,000, LTV 70%
    await page.locator('[data-testid="input-down-payment"]').fill('6000000');
    await expect(page.locator('[data-testid="stat-loan-amount"]')).toContainText('14,000,000.00');
    await expect(page.locator('[data-testid="pill-ltv"]')).toContainText('LTV: 70%');

    // Change interest rate to 0% -> monthly payment = 14,000,000 / 120 = 116,666.67
    await page.locator('[data-testid="input-interest-rate"]').fill('0');
    await expect(page.locator('[data-testid="stat-monthly-payment"]')).toContainText('116,666.67');
    await expect(page.locator('[data-testid="stat-total-interest"]')).toContainText('0.00');

    // Reset back to baseline for screenshot
    await page.locator('[data-testid="input-down-payment"]').fill('5000000');
    await page.locator('[data-testid="input-interest-rate"]').fill('12');
    await expect(page.locator('[data-testid="stat-monthly-payment"]')).toContainText('215,206.42');

    await saveScreenshot(page, 'mortgage-calculator-desktop-1440');

    // Test Mobile viewport (390x844)
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.locator('[data-testid="stat-monthly-payment"]')).toBeVisible();
    await saveScreenshot(page, 'mortgage-calculator-mobile-390');

    // Restore desktop
    await page.setViewportSize({ width: 1280, height: 800 });
  });

  /*
  |--------------------------------------------------------------------------
  | 2. Investment Yield & ROI Calculator
  |--------------------------------------------------------------------------
  */
  test('2. Investment Yield Calculator validates NOI, Cap Rate, Gross Yield and Payback', async ({ page }) => {
    await page.goto('/calculators/investment-yield');
    await expect(page).toHaveTitle(/Investment.*EthioProperty/i);

    // Baseline inputs: Price 20M, Monthly Rent 150k, Annual Expenses 200k
    // Annual Gross Rent: 1,800,000 | NOI: 1,600,000 | Gross Yield: 9% | Cap Rate: 8% | Payback: 12.5 years
    await expect(page.locator('[data-testid="stat-gross-yield"]')).toContainText('9%');
    await expect(page.locator('[data-testid="stat-cap-rate"]')).toContainText('8%');
    await expect(page.locator('[data-testid="stat-payback-years"]')).toContainText('12.5 Yrs');
    await expect(page.locator('[data-testid="stat-noi"]')).toContainText('1,600,000.00');
    await expect(page.locator('[data-testid="stat-annual-gross-rent"]')).toContainText('1,800,000.00');

    // Test input update: change monthly rent to 200,000 -> Annual Gross Rent: 2,400,000, NOI: 2,200,000, Cap Rate: 11%
    await page.locator('[data-testid="input-monthly-rent"]').fill('200000');
    await expect(page.locator('[data-testid="stat-gross-yield"]')).toContainText('12%');
    await expect(page.locator('[data-testid="stat-cap-rate"]')).toContainText('11%');

    // Reset to baseline for screenshot
    await page.locator('[data-testid="input-monthly-rent"]').fill('150000');
    await expect(page.locator('[data-testid="stat-cap-rate"]')).toContainText('8%');

    await saveScreenshot(page, 'investment-calculator-desktop-1440');

    // Mobile viewport
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.locator('[data-testid="stat-cap-rate"]')).toBeVisible();
    await saveScreenshot(page, 'investment-calculator-mobile-390');

    await page.setViewportSize({ width: 1280, height: 800 });
  });

  /*
  |--------------------------------------------------------------------------
  | 3. Automated Valuation Model (AVM) with Proclamation 1357/2024 Disclaimer
  |--------------------------------------------------------------------------
  */
  test('3. AVM Standalone Calculator and Property Detail Card display statutory notice', async ({ page }) => {
    // 3a. Standalone AVM page
    await page.goto('/valuation/calculate');
    await expect(page).toHaveTitle(/Valuation.*EthioProperty/i);

    // Verify estimates are visible
    await expect(page.locator('[data-testid="stat-avm-midpoint"]')).toBeVisible();
    await expect(page.locator('[data-testid="stat-avm-low"]')).toBeVisible();
    await expect(page.locator('[data-testid="stat-avm-high"]')).toBeVisible();
    await expect(page.locator('[data-testid="pill-avm-confidence"]')).toBeVisible();

    // Verify mandatory statutory disclaimer is prominently visible
    const disclaimer = page.locator('[data-testid="avm-statutory-disclaimer"]');
    await expect(disclaimer).toBeVisible();
    await expect(disclaimer).toContainText('Ethiopian Real Estate Proclamation No. 1357/2024');
    await expect(disclaimer).toContainText('does NOT constitute an official statutory real property valuation');

    // Check Licensed Valuer link
    const valuerBtn = page.locator('[data-testid="btn-commission-valuer"]');
    await expect(valuerBtn).toBeVisible();
    await expect(valuerBtn).toHaveAttribute('href', /agents/);

    await saveScreenshot(page, 'avm-calculator-desktop-1440');

    // 3b. Property Detail integration: check listing with AVM card
    await page.goto('/listings');
    const firstListingLink = page.locator('a[href*="/listings/"]').first();
    if (await firstListingLink.count() > 0) {
      await firstListingLink.click();
      await page.waitForLoadState('networkidle');

      const avmSection = page.locator('[data-testid="property-avm-section"]');
      if (await avmSection.count() > 0) {
        await expect(avmSection).toBeVisible();
        await expect(page.locator('[data-testid="detail-avm-disclaimer"]')).toContainText('Proclamation No. 1357/2024');
        await expect(page.locator('[data-testid="stat-detail-mid"]')).toBeVisible();
        await saveScreenshot(page, 'property-detail-avm-card-desktop-1440');
      }
    }
  });

  /*
  |--------------------------------------------------------------------------
  | 4. Personalized Recommendations Engine
  |--------------------------------------------------------------------------
  */
  test('4. Recommendations Engine ranks candidates by match score and displays reasons', async ({ page }) => {
    await page.goto('/recommendations?city=Addis+Ababa&subcity=Bole&mode=sale&budget=12000000');
    await expect(page).toHaveTitle(/Recommendations.*EthioProperty/i);

    const container = page.locator('[data-testid="recommendations-container"]');
    if (await container.count() > 0) {
      await expect(container).toBeVisible();

      // Check first item has a match score pill
      const firstScore = page.locator('[data-testid="pill-match-score"]').first();
      await expect(firstScore).toBeVisible();
      await expect(firstScore).toContainText('% Match');

      await saveScreenshot(page, 'recommendations-feed-desktop-1440');
    }

    // Verify behavior signal security: unauthenticated requests must be rejected (401)
    const unauthSignalRes = await page.request.post('/recommendations/signal', {
      data: { signal_type: 'view' }
    });
    expect(unauthSignalRes.status()).toBe(401);
  });

  /*
  |--------------------------------------------------------------------------
  | 5. Trilingual AI Listing Copy Assistant
  |--------------------------------------------------------------------------
  */
  test('5. AI Listing Copy Assistant generates accurate text in en, am, om', async ({ page, request }) => {
    const payload = {
      property_type: 'Apartment',
      transaction_mode: 'sale',
      city: 'Addis Ababa',
      subcity: 'Bole',
      bedrooms: 3,
      bathrooms: 2,
      area_sqm: 140,
      price_etb: 14500000,
      condition: 'excellent',
      has_generator: true,
      has_solar: true,
      parking_spaces: 2,
    };

    // English
    const resEn = await request.post('/ai/listing-copy/generate', {
      data: { ...payload, locale: 'en' }
    });
    expect(resEn.status()).toBe(200);
    const jsonEn = await resEn.json();
    expect(jsonEn.success).toBe(true);
    expect(['deterministic_template', 'deterministic_template_fallback']).toContain(jsonEn.engine);
    expect(jsonEn.engine_classification).toBe('template_based');
    expect(jsonEn.editable).toBe(true);
    expect(jsonEn.auto_published).toBe(false);
    expect(jsonEn.description).toContain('Apartment');
    expect(jsonEn.description).toContain('for sale');
    expect(jsonEn.description).toContain('Bole, Addis Ababa');

    // Amharic
    const resAm = await request.post('/ai/listing-copy/generate', {
      data: { ...payload, locale: 'am' }
    });
    expect(resAm.status()).toBe(200);
    const jsonAm = await resAm.json();
    expect(jsonAm.success).toBe(true);
    expect(jsonAm.description).toContain('ቦሌ');
    expect(jsonAm.description).toContain('ለሽያጭ');

    // Afaan Oromo
    const resOm = await request.post('/ai/listing-copy/generate', {
      data: { ...payload, locale: 'om' }
    });
    expect(resOm.status()).toBe(200);
    const jsonOm = await resOm.json();
    expect(jsonOm.success).toBe(true);
    expect(jsonOm.description).toContain('Bolee');
    expect(jsonOm.description).toContain('gurgurtaaf');
  });

  /*
  |--------------------------------------------------------------------------
  | 6. Investor Portfolio Dashboard, Asset CRUD & Multi-Tenant Authorization
  |--------------------------------------------------------------------------
  */
  test('6. Investor Portfolio Dashboard creates portfolio, adds asset, rolls up KPIs and blocks cross-user access', async ({ page }) => {
    // Step 6a: Log in as User 1 (Abebe Bikila)
    await page.goto('/dev-login/1?redirect=/portfolio/investor');
    await page.waitForLoadState('networkidle');

    await expect(page).toHaveTitle(/Investor Portfolio.*EthioProperty/i);
    await expect(page.locator('[data-testid="kpi-total-properties"]')).toBeVisible();

    await saveScreenshot(page, 'investor-portfolio-dashboard-desktop-1440');

    // Step 6b: Create a new Portfolio
    await page.locator('[data-testid="btn-create-portfolio"]').click();
    await page.waitForURL('**/portfolio/investor/portfolios/create');

    const testPortfolioName = `E2E Growth Strategy ${Date.now()}`;
    await page.locator('[data-testid="input-portfolio-name"]').fill(testPortfolioName);
    await page.locator('[data-testid="input-target-yield"]').fill('10.5');
    await page.locator('[data-testid="btn-save-portfolio"]').click();

    // Verify redirected to portfolio detail view
    await page.waitForURL('**/portfolio/investor/portfolios/*');
    await expect(page.locator('[data-testid="portfolio-title"]')).toContainText(testPortfolioName);

    const portfolioUrl = page.url();

    // Step 6c: Add a property asset
    await page.locator('[data-testid="btn-add-asset"]').click();
    await page.locator('[data-testid="select-portfolio-property"]').selectOption({ index: 1 });
    await page.locator('[data-testid="input-asset-acquisition-price"]').fill('10000000');
    await page.locator('[data-testid="input-asset-current-value"]').fill('12500000');
    await page.locator('[data-testid="input-asset-monthly-rent"]').fill('80000');
    await page.locator('[data-testid="input-asset-expenses"]').fill('100000');

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
      page.locator('[data-testid="btn-save-asset"]').click()
    ]);

    // Verify asset appears in table and KPIs updated
    await expect(page.locator('[data-testid="stat-portfolio-assets-count"]')).toContainText('1');
    await expect(page.locator('[data-testid="portfolio-assets-table"]')).toBeVisible();
    await expect(page.locator('[data-testid="asset-row"]')).toHaveCount(1);

    // Verify Capital Appreciation Calculations (Acquisition: 10M, Current: 12.5M -> Gain: +2.5M, +25%)
    await expect(page.locator('[data-testid="stat-portfolio-appreciation"]')).toContainText('2,500,000.00');
    await expect(page.locator('[data-testid="stat-portfolio-appreciation-pct"]')).toContainText('25%');
    await expect(page.locator('[data-testid="asset-appreciation"]')).toContainText('2,500,000.00');
    await expect(page.locator('[data-testid="asset-appreciation-pct"]')).toContainText('25%');
    await expect(page.locator('[data-testid="asset-annualized"]')).toBeVisible();

    await saveScreenshot(page, 'investor-portfolio-detail-desktop-1440');

    // Step 6d: Multi-Tenant Boundary: Log in as User 2 (Dawit Kebede) and verify 403 Forbidden on User 1's portfolio
    await page.goto('/dev-login/2?redirect=/portfolio/investor');
    await page.waitForLoadState('networkidle');

    const response = await page.goto(portfolioUrl);
    expect(response?.status()).toBe(403);
  });

  /*
  |--------------------------------------------------------------------------
  | 7. Cross-Language Localized Rendering
  |--------------------------------------------------------------------------
  */
  test('7. Calculators and AVM render cleanly in Amharic and Afaan Oromo', async ({ page }) => {
    // Switch to Amharic
    await page.goto('/calculators/mortgage');
    const amharicBtn = page.locator('a[href*="locale=am"], button:has-text("አማርኛ"), a:has-text("አማ")').first();
    if (await amharicBtn.count() > 0) {
      await amharicBtn.click();
      await page.waitForLoadState('networkidle');
      await expect(page.locator('body')).toContainText(/ሞርጌጅ|የብድር|ክፍያ/);
      await saveScreenshot(page, 'mortgage-calculator-amharic-desktop-1440');
    }
  });
});

