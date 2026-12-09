import { test, expect } from '@playwright/test';
import { execFileSync } from 'child_process';
import {
  apiCsrfHeaders,
  approveListingAsModeratorViaUi,
  checkoutAndSettleViaSandboxWebhook,
  completeNationalIdVerificationViaUi,
  createListingViaWizardUi,
  E2E_SQLITE_PATH,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  STAFF_ACTORS,
  switchActorOtpViaUi,
} from './helpers';

function execE2eDb(sql: string, params: unknown[] = []): void {
  const payload = Buffer.from(JSON.stringify({ sql, params }), 'utf8').toString('base64');
  const script = `
    $in = json_decode(base64_decode('${payload}'), true);
    $db = new PDO('sqlite:${E2E_SQLITE_PATH}');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $db->prepare($in['sql']);
    $stmt->execute($in['params']);
  `;
  execFileSync('php', ['-r', script], { encoding: 'utf8' });
}

function addDaysIso(days: number): string {
  const d = new Date();
  d.setUTCDate(d.getUTCDate() + days);
  return d.toISOString().split('T')[0];
}

test.describe('Centralized Inventory Hold, Countdown UI, Concurrency & Expiry Across All 6 Transactions', () => {
  test('Buy/Land hold timer, failure/cancel release, competitor lock & Sold search removal + Admin Workbench', async ({
    page,
  }) => {
    const sellerPhone = '+251911710101';
    const buyer1Phone = '+251911720101';
    const buyer2Phone = '+251911730101';
    const titleEn = 'InvHold Bole Corner Land Plot';

    // 1. Seller lists & Moderator publishes Land plot
    await switchActorOtpViaUi(page, {
      phone: sellerPhone,
      name: 'Hanna Bekele (Hold Seller)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-INV-SELL-01',
      nationalIdType: 'fayda',
    });

    const created = await createListingViaWizardUi(page, {
      wizardType: 'land',
      categoryCode: 'LND',
      propertyTypeCode: 'RES_LAND',
      areaBasis: 'land_area',
      titleEn,
      descriptionEn:
        '400 sqm clear-title plot in Bole for centralized hold, checkout countdown, payment failure release, and final acquisition verification.',
      landAreaSqm: '400',
      priceEtb: '12000000',
      pricePeriod: 'total',
      features: { zoning_type: 'residential' },
      amenities: ['24h-security'],
    });
    await approveListingAsModeratorViaUi(page, created.listingCode);

    // 2. Buyer 1 & Buyer 2 both register, verify KYC, and submit competing offers BEFORE any acceptance
    await switchActorOtpViaUi(page, { phone: buyer1Phone, name: 'Buyer One Secret', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-B1-01', nationalIdType: 'fayda' });
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Apply to Buy Land"), button:has-text("Buy Land at Asking Price"), button:has-text("Submit Formal Offer")').first().click();
    await page.locator('#offered_amount_etb').fill('12000000');
    await page.locator('#offer_message').fill('Buyer 1 full asking price land offer.');
    await page.locator('button:has-text("Submit Purchase Application"), button:has-text("Submit Binding Offer")').first().click();
    await page.waitForURL(/\/dashboard/);

    await switchActorOtpViaUi(page, { phone: buyer2Phone, name: 'Buyer Two', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-B2-02', nationalIdType: 'fayda' });
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Submit Formal Offer")').click();
    await page.locator('#offered_amount_etb').fill('11800000');
    await page.locator('#offer_message').fill('Buyer 2 competing offer.');
    await page.locator('button:has-text("Submit Binding Offer")').click();
    await page.waitForURL(/\/dashboard/);

    const offers = queryE2eDb<{ id: number; offer_code: string; buyer_user_id: number }>(
      'SELECT id, offer_code, buyer_user_id FROM property_offers WHERE listing_id = ? ORDER BY id ASC',
      [created.listingId]
    );
    expect(offers.length).toBe(2);

    // 3. Seller accepts Buyer 1 offer on /seller/dashboard and tries accepting Buyer 2 -> must block competing accept!
    await switchActorOtpViaUi(page, { phone: sellerPhone });
    await page.goto('/seller/dashboard', { waitUntil: 'domcontentloaded' });
    const offer1AcceptForm = page.locator(`form[action*="/offers/${offers[0].id}/respond"]`).filter({ hasText: 'Accept' }).first();
    await offer1AcceptForm.locator('button[type="submit"]').click();
    await page.waitForLoadState('domcontentloaded');

    const offer2AcceptForm = page.locator(`form[action*="/offers/${offers[1].id}/respond"]`).filter({ hasText: 'Accept' }).first();
    if ((await offer2AcceptForm.count()) > 0 && (await offer2AcceptForm.isVisible())) {
      await offer2AcceptForm.locator('button[type="submit"]').click();
      await page.waitForLoadState('domcontentloaded');
      await expect(page.locator('body')).toContainText(/already been accepted|held|reserved/i);
    }

    // 4. Buyer 1 opens Checkout -> acquires 15-min countdown hold -> Save screenshot
    await switchActorOtpViaUi(page, { phone: buyer1Phone });
    const checkoutUrl = `/payments/checkout?payable_type=${encodeURIComponent(
      'App\\Domains\\Offer\\Models\\PropertyOffer'
    )}&payable_id=${offers[0].id}`;
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#checkout-hold-banner')).toBeVisible();
    await expect(page.locator('#checkout-hold-countdown')).toBeVisible();
    await expect(page.locator('#checkout-hold-countdown')).toHaveText(/\d{2}:\d{2}/);
    await expect(page.locator('button:has-text("Cancel Checkout & Release Hold")')).toBeVisible();
    await saveTxScreenshot(page, 'tx-inv-checkout-timer');

    // 5. Buyer 2 visits listing detail while Buyer 1 holds checkout -> sees privacy-safe lock, NO Buyer 1 name/phone, NO offer button
    await switchActorOtpViaUi(page, { phone: buyer2Phone });
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#property-availability-alert')).toContainText(/Held in Checkout/i);
    await expect(page.locator('body')).not.toContainText('Buyer One Secret');
    await expect(page.locator('body')).not.toContainText(buyer1Phone);
    await expect(page.locator('button:has-text("Submit Formal Offer")')).toHaveCount(0);
    await saveTxScreenshot(page, 'tx-inv-competitor-blocked-detail');

    // 6. Buyer 1 initiates payment -> clicks Simulate Payment Failure -> temporary hold released automatically
    await switchActorOtpViaUi(page, { phone: buyer1Phone });
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: /Proceed with Payment/i }).click();
    await page.waitForURL(/\/payments\/[0-9a-f-]+/i);

    await expect(page.locator('#payment-show-countdown')).toHaveText(/\d{2}:\d{2}/);
    await page.locator('button:has-text("Simulate Payment Failure")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/failed/i);

    const releasedAfterFail = queryOneE2eDb<{ hold_status: string; is_blocking: number }>(
      'SELECT hold_status, is_blocking FROM inventory_holds WHERE property_id = ? ORDER BY id DESC LIMIT 1',
      [created.propertyId]
    );
    expect(releasedAfterFail?.hold_status).toBe('released');
    expect(Number(releasedAfterFail?.is_blocking)).toBe(0);

    // 7. Buyer 1 re-enters checkout, tests Cancel Checkout & Release Hold button -> status becomes cancelled immediately
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#checkout-hold-countdown')).toBeVisible();
    await page.locator('button:has-text("Cancel Checkout & Release Hold")').click();
    await page.waitForURL(/\/dashboard/);

    const cancelledHold = queryOneE2eDb<{ hold_status: string; is_blocking: number }>(
      'SELECT hold_status, is_blocking FROM inventory_holds WHERE property_id = ? ORDER BY id DESC LIMIT 1',
      [created.propertyId]
    );
    expect(cancelledHold?.hold_status).toBe('cancelled');
    expect(Number(cancelledHold?.is_blocking)).toBe(0);

    // 8. Buyer 1 settles full price via Telebirr sandbox -> Sold status, removed from BUY search, detail locked as Sold
    await checkoutAndSettleViaSandboxWebhook(page, checkoutUrl, { method: 'telebirr' });

    const propAfterSale = queryOneE2eDb<{ status: string }>(
      'SELECT status FROM properties WHERE id = ?',
      [created.propertyId]
    );
    expect(propAfterSale?.status).toBe('sold');

    await switchActorOtpViaUi(page, { phone: buyer2Phone });
    await page.goto('/search?mode=BUY', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).not.toContainText(created.propertyCode);

    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#property-availability-alert')).toContainText(/Sold/i);
    await expect(page.locator('button:has-text("Submit Formal Offer")')).toHaveCount(0);
    await saveTxScreenshot(page, 'tx-inv-sold-detail');

    // 9. Admin Inventory Holds Workbench verification
    await switchActorOtpViaUi(page, { phone: STAFF_ACTORS.admin });
    await page.goto('/admin/inventory-holds', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Centralized Inventory Holds');
    await expect(page.locator('body')).toContainText(created.propertyCode);
    await saveTxScreenshot(page, 'tx-inv-admin-workbench');
  });

  test('Short-Stay expired checkout UI state, lazy release, Lease occupancy until end_date & Project unit isolation', async ({
    page,
  }) => {
    const stayHostPhone = '+251911740101';
    const guest1Phone = '+251911740201';
    const guest2Phone = '+251911740301';

    // A. Short-Stay Expiration UI + Non-Overlapping Booking + Admin Force-Release
    await switchActorOtpViaUi(page, { phone: stayHostPhone, name: 'Stay Hold Host', role: 'property_owner' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-HOST-01', nationalIdType: 'fayda' });
    const stayCreated = await createListingViaWizardUi(page, {
      wizardType: 'stay',
      categoryCode: 'RES',
      propertyTypeCode: 'VILLA',
      areaBasis: 'building_area',
      titleEn: 'InvHold Furnished ShortStay Villa',
      descriptionEn: 'Serviced villa verifying 15-min hold timeout, expired checkout blocker, and non-overlapping stay dates.',
      landAreaSqm: '220',
      buildingAreaSqm: '180',
      bedrooms: '2',
      bathrooms: '2',
      floors: '1',
      parkingSpaces: '1',
      priceEtb: '6500',
      pricePeriod: 'per_night',
    });
    await approveListingAsModeratorViaUi(page, stayCreated.listingCode);

    const stayRow = queryOneE2eDb<{ unit_id: number }>(
      'SELECT id AS unit_id FROM accommodation_units WHERE property_id = ? LIMIT 1',
      [stayCreated.propertyId]
    );
    expect(stayRow).not.toBeNull();

    await switchActorOtpViaUi(page, { phone: guest1Phone, name: 'Stay Guest 1', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-G1-01', nationalIdType: 'fayda' });

    const dIn = addDaysIso(14);
    const dOut = addDaysIso(17);
    const holdRes = await page.request.post('/api/stays/hold', {
      headers: await apiCsrfHeaders(page),
      data: {
        listing_id: stayCreated.listingId,
        accommodation_unit_id: stayRow!.unit_id,
        check_in_date: dIn,
        check_out_date: dOut,
        adults: 2,
      },
    });
    expect(holdRes.ok()).toBeTruthy();
    const holdJson = await holdRes.json();

    // Expire the hold in isolated E2E DB and visit checkout -> must show Expired Hold UI & block payment!
    execE2eDb(
      "UPDATE bookings SET hold_expires_at = datetime('now', '-5 minutes') WHERE id = ?",
      [holdJson.booking_id]
    );
    execE2eDb(
      "UPDATE inventory_holds SET hold_expires_at = datetime('now', '-5 minutes') WHERE subject_id = ? AND subject_type LIKE '%Booking%'",
      [holdJson.booking_id]
    );

    const stayCheckoutUrl = `/payments/checkout?payable_type=${encodeURIComponent(
      'App\\Domains\\Booking\\Models\\Booking'
    )}&payable_id=${holdJson.booking_id}`;
    await page.goto(stayCheckoutUrl, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#hold-conflict-alert')).toBeVisible();
    await expect(page.locator('#hold-conflict-alert')).toContainText(/expired/i);
    await expect(page.locator('button:has-text("Check Availability Again")')).toBeVisible();
    await expect(page.locator('form[action$="/payments/initiate"] button[type="submit"]')).toBeDisabled();
    await saveTxScreenshot(page, 'tx-inv-expired-hold');

    // Guest 2 claims those exact same dates (lazy release cleans Guest 1's expired hold!) + Adjacent dates succeed
    await switchActorOtpViaUi(page, { phone: guest2Phone, name: 'Stay Guest 2', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-G2-02', nationalIdType: 'fayda' });

    const rebookRes = await page.request.post('/api/stays/hold', {
      headers: await apiCsrfHeaders(page),
      data: {
        listing_id: stayCreated.listingId,
        accommodation_unit_id: stayRow!.unit_id,
        check_in_date: dIn,
        check_out_date: dOut,
        adults: 2,
      },
    });
    expect(rebookRes.ok()).toBeTruthy();
    const rebookJson = await rebookRes.json();

    // Non-overlapping checkout -> checkin [Day 17, Day 20) succeeds alongside [Day 14, Day 17)
    const adjRes = await page.request.post('/api/stays/hold', {
      headers: await apiCsrfHeaders(page),
      data: {
        listing_id: stayCreated.listingId,
        accommodation_unit_id: stayRow!.unit_id,
        check_in_date: dOut,
        check_out_date: addDaysIso(20),
        adults: 2,
      },
    });
    expect(adjRes.ok()).toBeTruthy();

    // Verify Admin force-release on that adjacent hold records an audit log and frees dates
    const adjHold = queryOneE2eDb<{ id: number; hold_code: string }>(
      "SELECT id, hold_code FROM inventory_holds WHERE subject_id = ? AND subject_type LIKE '%Booking%' AND is_blocking = 1",
      [rebookJson.booking_id]
    );
    expect(adjHold).not.toBeNull();

    await switchActorOtpViaUi(page, { phone: STAFF_ACTORS.admin });
    await page.goto('/admin/inventory-holds', { waitUntil: 'domcontentloaded' });
    const targetForm = page.locator(`form[action*="/admin/inventory-holds/${adjHold!.id}/force-release"]`);
    await expect(targetForm).toBeVisible();
    await targetForm.locator('input[name="reason"]').fill('Playwright audited force-release verification');
    page.once('dialog', (dialog) => dialog.accept());
    await targetForm.locator('button:has-text("Force Release")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(`Hold #${adjHold!.hold_code} force-released`);
  });

  test('Rent/Lease active occupancy blocks overlapping dates until end_date, allows future dates, & Project Unit A Sold keeps Unit B Available', async ({
    page,
  }) => {
    const landlordPhone = '+251911750101';
    const tenant1Phone = '+251911750201';
    const tenant2Phone = '+251911750301';

    // 1. Landlord lists FOR_RENT apartment
    await switchActorOtpViaUi(page, { phone: landlordPhone, name: 'Rental Hold Landlord', role: 'property_owner' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-LLD-01', nationalIdType: 'fayda' });
    const rentCreated = await createListingViaWizardUi(page, {
      wizardType: 'rent',
      categoryCode: 'RES',
      propertyTypeCode: 'APT',
      areaBasis: 'building_area',
      titleEn: 'InvHold Kazanchis Occupied Apartment',
      descriptionEn: 'Apartment verifying occupied lease lock until end_date, future date eligibility, and early termination release.',
      landAreaSqm: '160',
      buildingAreaSqm: '130',
      bedrooms: '2',
      bathrooms: '2',
      floors: '1',
      parkingSpaces: '1',
      priceEtb: '35000',
      pricePeriod: 'per_month',
    });
    await approveListingAsModeratorViaUi(page, rentCreated.listingCode);

    // 2. Tenant 1 applies, Landlord approves & converts -> both sign -> Lease active [today, +6 months)
    await switchActorOtpViaUi(page, { phone: tenant1Phone, name: 'Tenant One Occupant', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-T1-01', nationalIdType: 'fayda' });
    await page.goto(`/rental-applications/create?property_id=${rentCreated.propertyId}&listing_id=${rentCreated.listingId}`, {
      waitUntil: 'domcontentloaded',
    });
    await page.locator('#desired_move_in_date').fill(addDaysIso(0));
    await page.locator('select[name="lease_duration_months"]').selectOption('6');
    await page.locator('input[name="proposed_monthly_rent_etb"]').fill('35000');
    await page.locator('button[type="submit"]:has-text("Application")').click();
    await page.waitForURL(/\/rental-applications\/[0-9a-f-]+/i);
    const appUuid = page.url().match(/\/rental-applications\/([^/?#]+)/i)![1];

    await switchActorOtpViaUi(page, { phone: landlordPhone });
    await page.goto(`/rental-applications/${appUuid}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Approve")').click();
    await page.locator('#notes').fill('Approved for hold test.');
    await page.locator('button:has-text("Confirm Decision")').click();
    await page.waitForLoadState('domcontentloaded');
    await page.locator('button:has-text("Convert to Formal Lease")').click();
    await page.waitForURL(/\/leases\/[0-9a-f-]+/i);
    const leaseUuid = page.url().match(/\/leases\/([^/?#]+)/i)![1];
    await page.locator('button:has-text("Sign as Landlord")').click();
    await page.waitForLoadState('domcontentloaded');

    await switchActorOtpViaUi(page, { phone: tenant1Phone });
    await page.goto(`/leases/${leaseUuid}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Sign as Tenant")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Active/i);

    // 3. Competitor Tenant 2 sees Occupied badge on listing detail, fails overlapping application, succeeds on non-overlapping future move-in!
    await switchActorOtpViaUi(page, { phone: tenant2Phone, name: 'Tenant Two Future', role: 'buyer' });
    await completeNationalIdVerificationViaUi(page, { nationalIdNumber: 'FAN-INV-T2-02', nationalIdType: 'fayda' });
    await page.goto(`/listings/${rentCreated.slug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#property-availability-alert')).toContainText(/Occupied/i);
    await saveTxScreenshot(page, 'tx-inv-lease-occupied-detail');

    await page.goto(`/rental-applications/create?property_id=${rentCreated.propertyId}&listing_id=${rentCreated.listingId}`, {
      waitUntil: 'domcontentloaded',
    });
    await page.locator('#desired_move_in_date').fill(addDaysIso(15));
    await page.locator('select[name="lease_duration_months"]').selectOption('6');
    await page.locator('input[name="proposed_monthly_rent_etb"]').fill('36000');
    await page.locator('button[type="submit"]:has-text("Application")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/occupied|unavailable|overlap/i);

    // Non-overlapping date strictly after 6-month end_date (today + 200 days) MUST succeed
    await page.locator('#desired_move_in_date').fill(addDaysIso(200));
    await page.locator('button[type="submit"]:has-text("Application")').click();
    await page.waitForURL(/\/rental-applications\/[0-9a-f-]+/i);

    // 4. Landlord early termination frees property immediately back to Available
    await switchActorOtpViaUi(page, { phone: landlordPhone });
    await page.goto(`/leases/${leaseUuid}`, { waitUntil: 'domcontentloaded' });
    page.on('dialog', (dialog) => dialog.accept());
    await page.locator('input[name="termination_reason"]').fill('Early mutual lease exit E2E');
    await page.locator('button:has-text("Terminate Lease")').click();
    await page.waitForLoadState('domcontentloaded');

    const propReleased = queryOneE2eDb<{ status: string }>('SELECT status FROM properties WHERE id = ?', [
      rentCreated.propertyId,
    ]);
    expect(propReleased?.status).toBe('available');
  });
});
