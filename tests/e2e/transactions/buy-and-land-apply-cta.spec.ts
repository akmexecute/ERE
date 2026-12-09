import { expect, test } from '@playwright/test';
import * as crypto from 'crypto';
import {
  completeNationalIdVerificationViaUi,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  switchActorOtpApi,
} from './helpers';

test.describe('Buy & Land Apply-to-Buy and Purchase CTA Verification', () => {
  test('buy and land listings expose Apply to Buy and Submit Formal Offer buttons and submit purchase application cleanly', async ({
    page,
  }) => {
    const pageErrors: string[] = [];
    const consoleErrors: string[] = [];
    const serverErrors: string[] = [];

    await page.route(/https:\/\/fonts\.(googleapis|gstatic)\.com\//, (route) =>
      route.fulfill({ status: 200, contentType: 'text/css', body: '' })
    );

    page.on('pageerror', (err) => pageErrors.push(err.message));
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        consoleErrors.push(msg.text());
      }
    });
    page.on('response', (res) => {
      if (res.status() >= 500 || (res.status() === 404 && !res.url().includes('favicon'))) {
        serverErrors.push(`${res.status()} ${res.url()}`);
      }
    });

    const suffix = String(Date.now()).slice(-4);
    const sellerPhone = `+25191155${suffix}`;
    const buyerPhone = `+25191166${suffix}`;

    // 1. Seed isolated seller, verified buyer, fixed-price BUY listing, and Land FOR_SALE listing in ere-e2e.sqlite
    await switchActorOtpApi(page, sellerPhone, `E2E Seller ${suffix}`, 'property_owner');
    const sellerRow = queryOneE2eDb<{ id: number }>('SELECT id FROM users WHERE phone = ?', [sellerPhone]);
    expect(sellerRow).not.toBeNull();

    await switchActorOtpApi(page, buyerPhone, `E2E Buyer ${suffix}`, 'buyer');
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: `FIN-BYR-${suffix}-99`,
      nationalIdType: 'fayda',
    });
    const buyerRow = queryOneE2eDb<{ id: number }>('SELECT id FROM users WHERE phone = ?', [buyerPhone]);
    expect(buyerRow).not.toBeNull();

    const resCat = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_categories WHERE code = 'RES' LIMIT 1`);
    const lndCat = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_categories WHERE code = 'LND' LIMIT 1`);
    const aptType = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_types WHERE code = 'APT' LIMIT 1`);
    const landType = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_types WHERE code = 'RES_LAND' LIMIT 1`);
    const city = queryOneE2eDb<{ id: number }>(`SELECT id FROM locations WHERE slug = 'addis-ababa' LIMIT 1`);
    const forSaleType = queryOneE2eDb<{ id: number }>(`SELECT id FROM listing_types WHERE code = 'FOR_SALE' LIMIT 1`);

    const fixedBuySlug = `e2e-fixed-buy-${suffix}`;
    const negLandSlug = `e2e-neg-land-${suffix}`;

    queryE2eDb(
      `INSERT INTO properties (uuid, property_code, owner_id, category_id, property_type_id, city_id, title_en, land_area_sqm, building_area_sqm, bedrooms, bathrooms, status, verification_level, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, 180, 150, 3, 2, 'available', 2, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [crypto.randomUUID(), `ETH-E2E-BUY-${suffix}`, sellerRow!.id, resCat!.id, aptType!.id, city!.id, `Bole Fixed Residence ${suffix}`]
    );
    const buyProp = queryOneE2eDb<{ id: number }>('SELECT id FROM properties WHERE property_code = ?', [`ETH-E2E-BUY-${suffix}`]);

    queryE2eDb(
      `INSERT INTO listings (uuid, listing_code, slug, property_id, published_by_user_id, listing_type_id, transaction_mode, price_etb, is_negotiable, status, published_at, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, 'BUY', 15000000, 0, 'published', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [crypto.randomUUID(), `LST-BUY-${suffix}`, fixedBuySlug, buyProp!.id, sellerRow!.id, forSaleType!.id]
    );

    queryE2eDb(
      `INSERT INTO properties (uuid, property_code, owner_id, category_id, property_type_id, city_id, title_en, land_area_sqm, building_area_sqm, status, verification_level, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, 500, 0, 'available', 2, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [crypto.randomUUID(), `ETH-E2E-LND-${suffix}`, sellerRow!.id, lndCat!.id, landType!.id, city!.id, `Summit Land Plot ${suffix}`]
    );
    const landProp = queryOneE2eDb<{ id: number }>('SELECT id FROM properties WHERE property_code = ?', [`ETH-E2E-LND-${suffix}`]);

    queryE2eDb(
      `INSERT INTO listings (uuid, listing_code, slug, property_id, published_by_user_id, listing_type_id, transaction_mode, price_etb, is_negotiable, status, published_at, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, 'BUY', 6800000, 1, 'published', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [crypto.randomUUID(), `LST-LND-${suffix}`, negLandSlug, landProp!.id, sellerRow!.id, forSaleType!.id]
    );
    const landListing = queryOneE2eDb<{ id: number }>('SELECT id FROM listings WHERE slug = ?', [negLandSlug]);

    // 2. Verify /search?mode=BUY & /search?category=land cards show Buy / Land Apply links & preserve category=land
    await page.goto('/search?mode=BUY', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Apply / Buy');

    await page.goto('/search?category=land', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('input[name="category"]')).toHaveValue('land');
    await expect(page.locator('body')).toContainText('Apply / Buy Land');
    await saveTxScreenshot(page, 'search-land-apply-cta');

    // 3. Verify Fixed-Price BUY listing shows "Buy at Asking Price" & locks asking price in Apply mode
    await page.goto(`/listings/${fixedBuySlug}`, { waitUntil: 'domcontentloaded' });
    const buyAtAskingBtn = page.getByRole('button', { name: /Buy at Asking Price/i });
    await buyAtAskingBtn.scrollIntoViewIfNeeded();
    await expect(buyAtAskingBtn).toBeVisible();
    await expect(page.getByRole('button', { name: /Submit Formal Offer/i })).toBeVisible();

    await buyAtAskingBtn.click();
    await expect(page.locator('#offered_amount_etb')).toBeVisible();
    await expect(page.locator('#offered_amount_etb')).toHaveValue('15000000');
    await expect(page.locator('#offered_amount_etb')).not.toBeEditable();
    await expect(page.getByRole('button', { name: /Submit Purchase Application/i })).toBeVisible();
    await saveTxScreenshot(page, 'buy-fixed-apply-modal');
    await page.getByRole('button', { name: 'Cancel' }).click();

    // 4. Verify Negotiable LAND listing shows "Apply to Buy Land" & "Submit Formal Offer", and submitting works E2E
    await page.goto(`/listings/${negLandSlug}`, { waitUntil: 'domcontentloaded' });
    const applyLandBtn = page.getByRole('button', { name: /Apply to Buy Land/i });
    await applyLandBtn.scrollIntoViewIfNeeded();
    await expect(applyLandBtn).toBeVisible();
    await expect(page.getByRole('button', { name: /Submit Formal Offer/i })).toBeVisible();
    await saveTxScreenshot(page, 'land-detail-apply-buttons');

    await applyLandBtn.click();
    await expect(page.locator('#offered_amount_etb')).toBeVisible();
    await expect(page.locator('#offered_amount_etb')).toHaveValue('6800000');
    await expect(page.locator('#offer_message')).toBeVisible();
    await saveTxScreenshot(page, 'land-apply-modal');

    await page.getByRole('button', { name: /Submit Purchase Application/i }).click();
    await page.waitForURL(/\/dashboard\?tab=purchases/, { timeout: 20000 });
    await expect(page.locator('body')).toContainText(`Summit Land Plot ${suffix}`);

    const createdOffer = queryOneE2eDb<{ id: number; status: string; latest_amount_etb: number }>(
      'SELECT id, status, latest_amount_etb FROM property_offers WHERE listing_id = ? AND buyer_user_id = ? ORDER BY id DESC LIMIT 1',
      [landListing!.id, buyerRow!.id]
    );
    expect(createdOffer).not.toBeNull();
    expect(createdOffer!.status).toBe('submitted');
    expect(Number(createdOffer!.latest_amount_etb)).toBe(6800000);

    // 5. Return to the land detail page as the same buyer -> sees active offer card instead of duplicate button
    await page.goto(`/listings/${negLandSlug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('link', { name: /View Offer & Negotiation/i })).toBeVisible();
    await saveTxScreenshot(page, 'land-detail-active-offer-card');

    // 6. Seller viewing their own listing sees Manage in Seller Dashboard
    await switchActorOtpApi(page, sellerPhone, `E2E Seller ${suffix}`, 'property_owner');
    await page.goto(`/listings/${negLandSlug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('You own this listing');
    await expect(page.getByRole('link', { name: /Manage in Seller Dashboard/i })).toBeVisible();

    expect(pageErrors, `Page errors: ${pageErrors.join(' | ')}`).toEqual([]);
    expect(consoleErrors, `Console errors: ${consoleErrors.join(' | ')}`).toEqual([]);
    expect(serverErrors, `Server 404/500 responses: ${serverErrors.join(' | ')}`).toEqual([]);
  });
});
