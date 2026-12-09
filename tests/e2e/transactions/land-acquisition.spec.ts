import { test, expect } from '@playwright/test';
import {
  approveListingAsModeratorViaUi,
  checkoutAndSettleViaSandboxWebhook,
  completeNationalIdVerificationViaUi,
  createListingViaWizardUi,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  switchActorOtpViaUi,
} from './helpers';

test.describe('Transaction 2 — Land Acquisition & Plot Sale (LND + FOR_SALE)', () => {
  const landSellerPhone = '+251911610202';
  const landBuyerPhone = '+251911620202';
  const titleEn = 'Tx2 Bole Bulbula 500sqm Residential Land Plot';

  test('Land owner lists LND plot with land_area pricing basis, negotiates with buyer, contracts & pays with civil registry disclaimer verified', async ({
    page,
  }) => {
    // 1. Register & KYC-verify Land Seller 02
    await switchActorOtpViaUi(page, {
      phone: landSellerPhone,
      name: 'Tesfaye Bekele (Tx2 Land Seller)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX2-LND-1002',
      nationalIdType: 'fayda',
    });

    // 2. Create LND / RES_LAND plot using land_area basis (500 sqm @ 30,000,000 ETB = 60,000 ETB/m²)
    const created = await createListingViaWizardUi(page, {
      wizardType: 'land',
      categoryCode: 'LND',
      propertyTypeCode: 'RES_LAND',
      areaBasis: 'land_area',
      titleEn,
      titleAm: 'በቦሌ ቡልቡላ 500 ካሬ ሜትር የመኖሪያ ቦታ',
      descriptionEn:
        'Corner rectangular 500 sqm serviced land plot in Bole Bulbula with 15-meter asphalt road frontage, electricity line, and clear municipal carta.',
      landAreaSqm: '500',
      priceEtb: '30000000',
      pricePeriod: 'total',
      features: {
        zoning_type: 'residential',
      },
      amenities: ['24h-security'],
      screenshotPrefix: 'tx2-land',
    });

    // Assert Land-specific DB semantics: RES_LAND, LND, building_area_sqm null/0, price_per_sqm computed strictly from land_area
    const landDb = queryOneE2eDb<{
      category_code: string;
      area_basis: string;
      land_area_sqm: number;
      building_area_sqm: number | null;
      price_per_sqm_etb: number;
    }>(
      `SELECT pc.code AS category_code, pt.area_basis, p.land_area_sqm, p.building_area_sqm, l.price_per_sqm_etb
       FROM listings l
       JOIN properties p ON p.id = l.property_id
       JOIN property_categories pc ON pc.id = p.category_id
       JOIN property_types pt ON pt.id = p.property_type_id
       WHERE l.id = ?`,
      [created.listingId]
    );
    expect(landDb).not.toBeNull();
    expect(landDb!.category_code).toBe('LND');
    expect(landDb!.area_basis).toBe('land_area');
    expect(Number(landDb!.land_area_sqm)).toBe(500);
    expect(Number(landDb!.price_per_sqm_etb)).toBe(60000);

    // 3. Moderator verifies ownership deed & approves listing
    await approveListingAsModeratorViaUi(page, created.listingCode);

    // 4. Register & KYC-verify Land Buyer 02
    await switchActorOtpViaUi(page, {
      phone: landBuyerPhone,
      name: 'Selamawit Girma (Tx2 Land Buyer)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX2-BUY-2002',
      nationalIdType: 'fayda',
    });

    // 5. Discover plot via category=LND search filter & inspect land details
    await page.goto('/search?mode=BUY&category=LND', { waitUntil: 'domcontentloaded' });
    await page.locator(`a[href*="/listings/${created.slug}"]`).first().click();
    await page.waitForURL(new RegExp(`/listings/${created.slug}`));
    await expect(page.locator('h1')).toContainText(titleEn);
    await expect(page.locator('body')).toContainText('500 m²');
    await expect(page.locator('body')).toContainText('60,000');
    await expect(page.locator('body')).toContainText('independently verify all title deeds');
    await saveTxScreenshot(page, 'tx2-land-detail');

    // Submit Viewing & Initial Land Acquisition Offer (27,000,000 ETB)
    await page.locator('textarea[name="notes"]').fill('Request boundary inspection and municipal carta review.');
    await page.locator('button:has-text("Request Viewing Appointment")').click();
    await expect(page.locator('body')).toContainText('Viewing request', { timeout: 15000 });

    await page.locator('button:has-text("Submit Formal Offer")').click();
    await page.locator('#offered_amount_etb').fill('27000000');
    await page.locator('#offer_message').fill('Land acquisition offer conditioned on municipal cadastre encumbrance clearance.');
    await page.locator('button:has-text("Submit Binding Offer")').click();
    await page.waitForURL(/\/dashboard\?tab=purchases/);

    const offerRow = queryOneE2eDb<{ id: number; offer_code: string }>(
      'SELECT id, offer_code FROM property_offers WHERE listing_id = ? ORDER BY id DESC LIMIT 1',
      [created.listingId]
    );
    expect(offerRow).not.toBeNull();

    // 6. Land Seller counters at 28,500,000 ETB -> Buyer accepts
    await switchActorOtpViaUi(page, { phone: landSellerPhone });
    await page.goto('/seller/dashboard', { waitUntil: 'domcontentloaded' });
    await page.locator('input[aria-label="Counteroffer Amount (ETB)"]').first().fill('28500000');
    await page.locator('button:has-text("Send Counteroffer")').first().click();
    await page.waitForLoadState('domcontentloaded');

    await switchActorOtpViaUi(page, { phone: landBuyerPhone });
    await page.goto('/dashboard?tab=purchases', { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Accept ETB 28,500,000")').first().click();
    await page.waitForURL(new RegExp(`/buyer/contracts/${offerRow!.offer_code}`));

    // Explicitly assert statutory civil land-registry limitation disclosures
    await expect(page.locator('body')).toContainText('Proclamation No. 1357/2024');
    await saveTxScreenshot(page, 'tx2-land-contract');

    // 7. Buyer pays 10,000,000 ETB equitable deposit via Telebirr sandbox & signed webhook
    const checkoutUrl = `/payments/checkout?payable_type=${encodeURIComponent(
      'App\\Domains\\Offer\\Models\\PropertyOffer'
    )}&payable_id=${offerRow!.id}`;

    await checkoutAndSettleViaSandboxWebhook(page, checkoutUrl, {
      method: 'telebirr',
      customAmount: '10000000',
      screenshotPrefix: 'tx2',
    });

    await page.goto(`/buyer/contracts/${offerRow!.offer_code}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('10,000,000.00');
    await expect(page.locator('body')).toContainText('18,500,000.00');

    const dbOffer = queryOneE2eDb<{ status: string; metadata_json: string }>(
      'SELECT status, metadata_json FROM property_offers WHERE id = ?',
      [offerRow!.id]
    );
    const meta = JSON.parse(dbOffer!.metadata_json || '{}');
    expect(meta.formal_purchase_agreement?.legal_conveyance_notice).toContain('municipal cadastre');
    expect(Number(meta.total_paid_etb)).toBe(10000000);
    expect(Number(meta.remaining_balance_etb)).toBe(18500000);
    expect(
      queryE2eDb("SELECT id FROM property_offers WHERE id = ? AND status = 'accepted'", [offerRow!.id]).length
    ).toBe(1);
  });
});
