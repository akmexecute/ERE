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

test.describe('Transaction 1 — Residential Property Purchase (FOR_SALE / BUY)', () => {
  const sellerPhone = '+251911610101';
  const buyerPhone = '+251911620101';
  const peerPhone = '+251911630101';
  const titleEn = 'Tx1 Bole Diplomatic G+2 Residence';

  test('Full supplier-to-buyer property purchase lifecycle with multi-round negotiation, contract snapshot, safe payment & isolation checks', async ({
    page,
  }) => {
    // 1. Register & KYC-verify Seller 01
    await switchActorOtpViaUi(page, {
      phone: sellerPhone,
      name: 'Kebede Tadesse (Tx1 Seller)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX1-SELL-1001',
      nationalIdType: 'fayda',
    });

    // 2. Seller 01 creates property & FOR_SALE listing via 5-step wizard (photos + ownership deed)
    const created = await createListingViaWizardUi(page, {
      wizardType: 'sale',
      categoryCode: 'RES',
      propertyTypeCode: 'VILLA',
      areaBasis: 'building_area',
      titleEn,
      titleAm: 'በቦሌ ዲፕሎማቲክ ሰፈር ዘመናዊ ቪላ',
      descriptionEn:
        'Verified G+2 villa in Bole Diplomatic enclave featuring 4 bedrooms, standby generator, reserve water tank, and gated parking compound.',
      landAreaSqm: '380',
      buildingAreaSqm: '275',
      bedrooms: '4',
      bathrooms: '3',
      floors: '2',
      parkingSpaces: '2',
      priceEtb: '22000000',
      pricePeriod: 'total',
      screenshotPrefix: 'tx1-seller',
    });

    // 3. Moderator inspects, verifies ownership docs & publishes listing
    await approveListingAsModeratorViaUi(page, created.listingCode);
    const publishedListing = queryOneE2eDb<{ status: string }>(
      'SELECT status FROM listings WHERE id = ?',
      [created.listingId]
    );
    const verifiedProp = queryOneE2eDb<{ ownership_status: string; verification_level: number }>(
      'SELECT ownership_status, verification_level FROM properties WHERE id = ?',
      [created.propertyId]
    );
    expect(publishedListing?.status).toBe('published');
    expect(verifiedProp?.ownership_status).toBe('documents_reviewed');

    // 4. Register & KYC-verify Buyer 01
    await switchActorOtpViaUi(page, {
      phone: buyerPhone,
      name: 'Mekdes Alemu (Tx1 Buyer)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX1-BUY-2001',
      nationalIdType: 'fayda',
    });

    // 5. Buyer 01 searches marketplace, opens detail, saves favorite, sends inquiry, requests viewing
    await page.goto('/search?mode=BUY', { waitUntil: 'domcontentloaded' });
    await page.locator(`a[href*="/listings/${created.slug}"]`).first().click();
    await page.waitForURL(new RegExp(`/listings/${created.slug}`));
    await expect(page.locator('h1')).toContainText(titleEn);

    // Save Favorite
    await page.locator('form[action$="/favorites"] button[type="submit"]').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Saved');

    // Send Direct Inquiry
    await page.locator('button:has-text("Direct Platform Inquiry")').click();
    await page
      .locator('textarea[name="initial_message"]')
      .fill('Hello Seller 01, please share inspection availability for this Bole residence.');
    await page.locator('button:has-text("Send Inquiry")').click();
    await page.waitForLoadState('domcontentloaded');

    // Revisit detail & schedule viewing via interactive viewing card
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await page.locator('textarea[name="notes"]').fill('Buyer 01 inspection request for afternoon confirmation.');
    await page.locator('button:has-text("Afternoon (14:00 - 17:00)")').click();
    await page.locator('button:has-text("Request Viewing Appointment")').click();
    await expect(page.locator('body')).toContainText('Viewing request', { timeout: 15000 });

    const viewing = queryOneE2eDb<{ id: number; status: string }>(
      'SELECT id, status FROM property_viewings WHERE listing_id = ? ORDER BY id DESC LIMIT 1',
      [created.listingId]
    );
    expect(viewing).not.toBeNull();
    expect(viewing!.status).toBe('requested');

    // 6. Seller 01 confirms viewing on /seller/dashboard
    await switchActorOtpViaUi(page, { phone: sellerPhone });
    await page.goto('/seller/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(titleEn);
    await page.locator('button:has-text("Confirm Slot")').first().click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Viewing status updated');

    const confirmedViewing = queryOneE2eDb<{ status: string }>(
      'SELECT status FROM property_viewings WHERE id = ?',
      [viewing!.id]
    );
    expect(confirmedViewing?.status).toBe('confirmed');

    // 7. Buyer 01 submits initial Offer (19,500,000 ETB)
    await switchActorOtpViaUi(page, { phone: buyerPhone });
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Submit Formal Offer")').click();
    await page.locator('#offered_amount_etb').fill('19500000');
    await page.locator('#offer_message').fill('Offer 1: 19.5M ETB contingent on title review and inspection.');
    await page.locator('button:has-text("Submit Binding Offer")').click();
    await page.waitForURL(/\/dashboard\?tab=purchases/);
    await expect(page.locator('body')).toContainText('submitted');

    const offerRow = queryOneE2eDb<{ id: number; offer_code: string; status: string; awaiting_response_from: string }>(
      'SELECT id, offer_code, status, awaiting_response_from FROM property_offers WHERE listing_id = ? ORDER BY id DESC LIMIT 1',
      [created.listingId]
    );
    expect(offerRow).not.toBeNull();
    expect(offerRow!.status).toBe('submitted');
    expect(offerRow!.awaiting_response_from).toBe('seller');

    // 8. Seller 01 submits Counteroffer (21,000,000 ETB) on /seller/dashboard
    await switchActorOtpViaUi(page, { phone: sellerPhone });
    await page.goto('/seller/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(offerRow!.offer_code);
    await page.locator('input[aria-label="Counteroffer Amount (ETB)"]').first().fill('21000000');
    await page.locator('button:has-text("Send Counteroffer")').first().click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Countered');

    // 9. Buyer 01 accepts Counteroffer (Round 3) -> formalized contract + Seller Identity snapshot
    await switchActorOtpViaUi(page, { phone: buyerPhone });
    await page.goto('/dashboard?tab=purchases', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(offerRow!.offer_code);
    await saveTxScreenshot(page, 'tx1-buyer-counteroffer-accept');
    await page.locator(`button:has-text("Accept ETB 21,000,000")`).first().click();
    await page.waitForURL(new RegExp(`/buyer/contracts/${offerRow!.offer_code}`));

    await expect(page.locator('h1')).toContainText(offerRow!.offer_code);
    await expect(page.locator('body')).toContainText('Verified Seller & Developer Identity Record');
    await expect(page.locator('body')).toContainText('Proclamation No. 1357/2024');
    await saveTxScreenshot(page, 'tx1-buyer-contract');

    // 10. Buyer 01 settles first installment (5,000,000 ETB) via Telebirr sandbox + webhook
    const checkoutUrl = `/payments/checkout?payable_type=${encodeURIComponent(
      'App\\Domains\\Offer\\Models\\PropertyOffer'
    )}&payable_id=${offerRow!.id}`;

    // Verify overpayment guard rejects > remaining balance (25M > 21M)
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
    await page.locator('#customAmount').fill('25000000');
    await page.getByRole('button', { name: /Proceed with Payment/i }).click();
    await expect(page.getByRole('alert')).toContainText(/exceeds the remaining/i);

    await checkoutAndSettleViaSandboxWebhook(page, checkoutUrl, {
      method: 'telebirr',
      customAmount: '5000000',
      screenshotPrefix: 'tx1',
    });

    // Reload contract & assert updated balances + audit logs + ledger postings
    await page.goto(`/buyer/contracts/${offerRow!.offer_code}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('5,000,000.00');
    await expect(page.locator('body')).toContainText('16,000,000.00');

    const settledOffer = queryOneE2eDb<{ status: string; latest_amount_etb: number; metadata_json: string }>(
      'SELECT status, latest_amount_etb, metadata_json FROM property_offers WHERE id = ?',
      [offerRow!.id]
    );
    expect(settledOffer?.status).toBe('accepted');
    const offerMeta = JSON.parse(settledOffer!.metadata_json || '{}');
    expect(Number(offerMeta.total_paid_etb)).toBe(5000000);
    expect(Number(offerMeta.remaining_balance_etb)).toBe(16000000);

    const events = queryE2eDb('SELECT round_number, actor_party, event_type FROM offer_negotiation_events WHERE property_offer_id = ? ORDER BY round_number', [
      offerRow!.id,
    ]);
    expect(events.length).toBeGreaterThanOrEqual(3);

    const ledgerGroups = queryE2eDb(
      `SELECT id FROM journal_posting_groups WHERE source_type LIKE '%Payment%' ORDER BY id DESC LIMIT 1`
    );
    expect(ledgerGroups.length).toBeGreaterThan(0);

    // 11. Cross-Actor Isolation Check: Peer Bystander cannot inspect Buyer 01 contract or checkout
    await switchActorOtpViaUi(page, {
      phone: peerPhone,
      name: 'Bystander Peer 01',
      role: 'buyer',
    });
    const peerContractRes = await page.request.get(`/buyer/contracts/${offerRow!.offer_code}`);
    expect(peerContractRes.status()).toBe(403);
    const peerCheckoutRes = await page.request.get(checkoutUrl);
    expect(peerCheckoutRes.status()).toBe(403);
  });
});
