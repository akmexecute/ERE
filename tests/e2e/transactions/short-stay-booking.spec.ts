import { test, expect } from '@playwright/test';
import {
  apiCsrfHeaders,
  approveListingAsModeratorViaUi,
  checkoutAndSettleViaSandboxWebhook,
  completeNationalIdVerificationViaUi,
  createListingViaWizardUi,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  switchActorOtpViaUi,
} from './helpers';

function addDaysIso(days: number): string {
  const d = new Date();
  d.setUTCDate(d.getUTCDate() + days);
  return d.toISOString().split('T')[0];
}

test.describe('Transaction 3 — Short-Stay Host & Guest Booking (SHORT_STAY / STAY)', () => {
  const hostPhone = '+251911610303';
  const guest1Phone = '+251911620303';
  const guest2Phone = '+251911630303';
  const stayTitle = 'Tx3 Skylight Furnished Villa Bole';

  test('Host creates stay, guests test quotes/concurrency/booking/payment/check-in/out/credentials timing, housekeeping & cancellation', async ({
    page,
  }) => {
    // 1. Register & KYC-verify Short-Stay Host
    await switchActorOtpViaUi(page, {
      phone: hostPhone,
      name: 'Tigist Worku (Tx3 Host)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX3-HST-1003',
      nationalIdType: 'fayda',
    });

    // 2. Host creates SHORT_STAY property via wizard
    const created = await createListingViaWizardUi(page, {
      wizardType: 'stay',
      categoryCode: 'RES',
      propertyTypeCode: 'VILLA',
      areaBasis: 'building_area',
      titleEn: stayTitle,
      descriptionEn:
        'Furnished serviced short-stay residence in Bole featuring fiber internet, backup generator, gated parking, and smart keypad entry.',
      landAreaSqm: '260',
      buildingAreaSqm: '210',
      bedrooms: '3',
      bathrooms: '2',
      floors: '1',
      parkingSpaces: '1',
      priceEtb: '8000',
      pricePeriod: 'per_night',
      screenshotPrefix: 'tx3-host',
    });

    const stayCheck = queryOneE2eDb<{
      transaction_mode: string;
      profile_id: number;
      unit_id: number;
      wifi_ssid: string;
    }>(
      `SELECT l.transaction_mode, sp.id AS profile_id, au.id AS unit_id, hm.wifi_ssid
       FROM listings l
       JOIN stay_listing_profiles sp ON sp.listing_id = l.id
       JOIN accommodation_units au ON au.property_id = l.property_id
       JOIN house_manuals hm ON hm.stay_listing_profile_id = sp.id
       WHERE l.id = ?
       LIMIT 1`,
      [created.listingId]
    );
    expect(stayCheck).not.toBeNull();
    expect(stayCheck!.transaction_mode).toBe('STAY');

    // 3. Moderator approves & publishes Short-Stay listing
    await approveListingAsModeratorViaUi(page, created.listingCode);

    // Verify Host self-booking is forbidden (403)
    await switchActorOtpViaUi(page, { phone: hostPhone });
    const selfHoldRes = await page.request.post('/api/stays/hold', {
      headers: await apiCsrfHeaders(page),
      data: {
        listing_id: created.listingId,
        accommodation_unit_id: stayCheck!.unit_id,
        check_in_date: addDaysIso(5),
        check_out_date: addDaysIso(8),
        adults: 2,
      },
    });
    expect(selfHoldRes.status()).toBe(403);

    // 4. Register & KYC-verify Guest 01
    await switchActorOtpViaUi(page, {
      phone: guest1Phone,
      name: 'Yohannes Desta (Tx3 Guest)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX3-GST-2003',
      nationalIdType: 'fayda',
    });

    // Discover stay on /stays catalog & navigate to /stays/{slug}
    await page.goto('/stays', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(stayTitle);
    await page.goto(`/stays/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText(stayTitle);

    // Future dates (outside 24h check-in window): today+5 .. today+8 (3 nights)
    const futureIn = addDaysIso(5);
    const futureOut = addDaysIso(8);
    const dateInputs = page.locator('input[type="date"]');
    await dateInputs.nth(0).fill(futureIn);
    await dateInputs.nth(1).fill(futureOut);
    await dateInputs.nth(1).dispatchEvent('change');
    await page.waitForTimeout(600);

    // Invalid checkout <= checkin guard test
    const badQuoteRes = await page.request.post('/api/stays/quote', {
      headers: await apiCsrfHeaders(page),
      data: { check_in_date: futureIn, check_out_date: futureIn, slug: created.slug },
    });
    expect(badQuoteRes.status()).toBe(422);

    // Place real 15-min Hold via UI button
    await page.locator('button:has-text("Instant Book & Hold Dates")').click();
    const proceedPayLink = page.locator('a:has-text("Hold Active — Proceed to Payment")');
    await expect(proceedPayLink).toBeVisible({ timeout: 15000 });
    await saveTxScreenshot(page, 'tx3-guest-hold-active');

    const futureBooking = queryOneE2eDb<{ id: number; uuid: string; booking_code: string; status: string }>(
      'SELECT id, uuid, booking_code, status FROM bookings WHERE stay_listing_profile_id = ? ORDER BY id DESC LIMIT 1',
      [stayCheck!.profile_id]
    );
    expect(futureBooking).not.toBeNull();
    expect(futureBooking!.status).toBe('awaiting_payment');

    // Concurrency / Overlap check: Guest 02 attempts overlapping dates -> blocked
    await switchActorOtpViaUi(page, {
      phone: guest2Phone,
      name: 'Dawit Tsegaye (Tx3 Overlap Guest)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX3-GST2-3003',
      nationalIdType: 'fayda',
    });
    const overlapRes = await page.request.post('/api/stays/hold', {
      headers: await apiCsrfHeaders(page),
      data: {
        listing_id: created.listingId,
        accommodation_unit_id: stayCheck!.unit_id,
        check_in_date: addDaysIso(6),
        check_out_date: addDaysIso(9),
        adults: 2,
      },
    });
    expect(overlapRes.status()).toBe(422);

    // Back to Guest 01 -> complete Telebirr checkout & signed webhook for future booking
    await switchActorOtpViaUi(page, { phone: guest1Phone });
    const futureCheckoutUrl = `/payments/checkout?payable_type=${encodeURIComponent(
      'App\\Domains\\Booking\\Models\\Booking'
    )}&payable_id=${futureBooking!.id}`;

    await checkoutAndSettleViaSandboxWebhook(page, futureCheckoutUrl, {
      method: 'telebirr',
      screenshotPrefix: 'tx3-future',
    });

    // Future trip (>24h prior to check-in): Sensitive Wi-Fi & Door PIN MUST remain LOCKED
    await page.goto(`/stays/bookings/${futureBooking!.uuid}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Access Locked');
    await expect(page.locator('body')).not.toContainText(stayCheck!.wifi_ssid);
    await saveTxScreenshot(page, 'tx3-credentials-locked-early');

    // Cancel future booking & verify refund & calendar release
    const cancelRes = await page.request.post('/api/stays/cancel', {
      headers: await apiCsrfHeaders(page),
      data: { booking_code: futureBooking!.booking_code, reason: 'Guest schedule changed' },
    });
    expect(cancelRes.ok()).toBeTruthy();
    const cancelledRow = queryOneE2eDb<{ status: string }>('SELECT status FROM bookings WHERE id = ?', [
      futureBooking!.id,
    ]);
    expect(cancelledRow?.status).toBe('cancelled');

    const releasedCal = queryE2eDb(
      `SELECT id FROM availability_calendars WHERE booking_id = ?`,
      [futureBooking!.id]
    );
    expect(releasedCal.length).toBe(0);

    // 5. Now Guest 01 books same-day check-in (inside 24h release window): today .. today+2
    await page.goto(`/stays/${created.slug}`, { waitUntil: 'domcontentloaded' });
    const todayIn = addDaysIso(0);
    const todayOut = addDaysIso(2);
    await page.locator('input[type="date"]').nth(0).fill(todayIn);
    await page.locator('input[type="date"]').nth(1).fill(todayOut);
    await page.locator('input[type="date"]').nth(1).dispatchEvent('change');
    await page.waitForTimeout(500);
    await page.locator('button:has-text("Instant Book & Hold Dates")').click();
    await expect(page.locator('a:has-text("Hold Active — Proceed to Payment")')).toBeVisible({ timeout: 15000 });

    const activeBooking = queryOneE2eDb<{ id: number; uuid: string; booking_code: string }>(
      'SELECT id, uuid, booking_code FROM bookings WHERE stay_listing_profile_id = ? ORDER BY id DESC LIMIT 1',
      [stayCheck!.profile_id]
    );
    expect(activeBooking).not.toBeNull();

    await checkoutAndSettleViaSandboxWebhook(
      page,
      `/payments/checkout?payable_type=${encodeURIComponent(
        'App\\Domains\\Booking\\Models\\Booking'
      )}&payable_id=${activeBooking!.id}`,
      { method: 'telebirr' }
    );

    // Inside 24h check-in window: Sensitive Wi-Fi & Smart Lock PIN MUST BE UNLOCKED!
    await page.goto(`/stays/bookings/${activeBooking!.uuid}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Access Active');
    await expect(page.locator('body')).toContainText(stayCheck!.wifi_ssid);
    await expect(page.locator('body')).toContainText('AddisStay2026!');
    await saveTxScreenshot(page, 'tx3-credentials-unlocked-24h');

    // Guest records Check-In -> Checkout via Trip modals -> triggers CleaningTask & REVOKES credentials!
    await page.locator('button:has-text("Record Check-In")').click();
    await page.locator('button:has-text("Confirm Check-In")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Checked in/i);

    await page.locator('button[type="button"]:has-text("Complete Checkout")').click();
    await page.locator('form[action$="/check-out"] button[type="submit"]').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Checked out/i);
    await expect(page.locator('body')).toContainText('Access Locked');
    await expect(page.locator('body')).not.toContainText('AddisStay2026!');
    await saveTxScreenshot(page, 'tx3-credentials-revoked-checkout');

    const dbTasks = queryE2eDb('SELECT status FROM cleaning_tasks WHERE accommodation_unit_id = ?', [
      stayCheck!.unit_id,
    ]);
    expect(dbTasks.length).toBeGreaterThan(0);

    // Verify Host Dashboard shows booking & payout schedule
    await switchActorOtpViaUi(page, { phone: hostPhone });
    await page.goto('/dashboard?tab=stays', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(activeBooking!.booking_code);
    await page.goto('/host/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Host Operations');

    const payoutRows = queryE2eDb('SELECT id, status, net_payable_etb FROM host_payouts WHERE booking_id = ?', [
      activeBooking!.id,
    ]);
    expect(payoutRows.length).toBeGreaterThan(0);

    // Cross-actor isolation check: Guest 02 cannot view Guest 01 trip page
    await switchActorOtpViaUi(page, { phone: guest2Phone });
    const crossTrip = await page.request.get(`/stays/bookings/${activeBooking!.uuid}`);
    expect(crossTrip.status()).toBe(403);
  });
});
