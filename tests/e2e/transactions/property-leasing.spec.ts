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

test.describe('Transaction 4 — Commercial Property Leasing (FOR_LEASE / LEASE)', () => {
  const lessorPhone = '+251911640401';
  const lesseePhone = '+251911640402';
  const peerPhone = '+251911640403';
  const titleEn = 'Tx4 Bole Medhanialem Grade-A Corporate Office Suite';

  test('Full commercial lessor-to-lessee lease flow with lease terms negotiation, bilateral lease signing, schedule generation & Telebirr advance payment', async ({
    page,
  }) => {
    // 1. Register & KYC-verify Commercial Lessor
    await switchActorOtpViaUi(page, {
      phone: lessorPhone,
      name: 'Dereje Mekonnen (Tx4 Lessor)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX4-LSR-4001',
      nationalIdType: 'fayda',
    });

    // 2. Create FOR_LEASE commercial office listing via 5-step wizard
    const created = await createListingViaWizardUi(page, {
      wizardType: 'lease',
      categoryCode: 'COM',
      propertyTypeCode: 'OFFICE',
      areaBasis: 'building_area',
      titleEn,
      titleAm: 'በቦሌ መድኃኒዓለም ዘመናዊ የቢሮ ቦታ ለሊዝ',
      descriptionEn:
        'Full-floor Grade-A commercial office space in Bole Medhanialem with partitioned boardroom, backup generator, high-speed fiber trunk, and 4 reserved parking bays.',
      landAreaSqm: '450',
      buildingAreaSqm: '260',
      bathrooms: '2',
      floors: '4',
      parkingSpaces: '4',
      priceEtb: '1440000',
      pricePeriod: 'per_year',
      screenshotPrefix: 'tx4-lessor',
    });

    // 3. Moderator verifies ownership & approves commercial lease listing
    await approveListingAsModeratorViaUi(page, created.listingCode);
    const listingRow = queryOneE2eDb<{ status: string; transaction_mode: string; price_period: string }>(
      'SELECT status, transaction_mode, price_period FROM listings WHERE id = ?',
      [created.listingId]
    );
    expect(listingRow?.status).toBe('published');
    expect(listingRow?.transaction_mode).toBe('LEASE');
    expect(listingRow?.price_period).toBe('per_year');

    // 4. Register & KYC-verify Lessee 01
    await switchActorOtpViaUi(page, {
      phone: lesseePhone,
      name: 'Hanna Tesfaye (Tx4 Lessee)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX4-LES-4002',
      nationalIdType: 'fayda',
    });

    // 5. Browse commercial FOR_LEASE search & inspect property distinction from rental
    await page.goto('/search?mode=LEASE', { waitUntil: 'domcontentloaded' });
    await page.locator(`a[href*="/listings/${created.slug}"]`).first().click();
    await page.waitForURL(new RegExp(`/listings/${created.slug}`));
    await expect(page.locator('h1')).toContainText(titleEn);
    await expect(page.locator('body')).toContainText(/LEASE/i);
    await expect(page.locator('body')).toContainText('Apply for Commercial Lease');
    await saveTxScreenshot(page, 'tx4-lessee-listing-detail');

    // 6. Lessee requests commercial site viewing & submits commercial lease offer terms
    await page.locator('textarea[name="notes"]').fill('Requesting commercial MEP & floor-plan inspection before 2-year lease commitment.');
    await page.locator('button:has-text("Morning (09:00 - 12:00)")').click();
    await page.locator('button:has-text("Request Viewing Appointment")').click();
    await expect(page.locator('body')).toContainText('Viewing request', { timeout: 15000 });

    await page.locator('button:has-text("Propose Lease Terms")').click();
    await page.locator('#offered_amount_etb').fill('1380000');
    await page.locator('#offer_message').fill('Proposing 24-month corporate lease at 1,380,000 ETB/year (115,000 ETB/month equivalent).');
    await page.locator('button:has-text("Submit Binding Offer")').click();
    await page.waitForURL(/\/dashboard\?tab=purchases/);
    await expect(page.locator('body')).toContainText('submitted');

    // 7. Lessee navigates back to listing & clicks "Apply for Commercial Lease" to formalize lease application
    await page.goto(`/listings/${created.slug}`, { waitUntil: 'domcontentloaded' });
    await page.locator('a:has-text("Apply for Commercial Lease")').click();
    await page.waitForURL(/\/rental-applications\/create/);
    await expect(page.locator('body')).toContainText('Commercial Lease Target (FOR_LEASE)');
    await expect(page.locator('body')).toContainText('1,440,000.00 ETB / year');
    await expect(page.locator('body')).toContainText('120,000.00 ETB / month');

    await page.locator('select[name="lease_duration_months"]').selectOption('24');
    await page.locator('input[name="proposed_monthly_rent_etb"]').fill('115000');
    await page.locator('select[name="payment_frequency"]').selectOption('annual');
    await page.locator('input[name="occupant_count"]').fill('12');
    await page
      .locator('textarea[name="applicant_message"]')
      .fill('Corporate headquarters expansion for 24-month commercial lease with annual advance structure.');
    await saveTxScreenshot(page, 'tx4-lessee-commercial-application');

    await page.locator('button[type="submit"]:has-text("Submit Commercial Lease Application")').click();
    await page.waitForURL(/\/rental-applications\/[0-9a-f-]+/i);

    const appUrlMatch = page.url().match(/\/rental-applications\/([^/?#]+)/i);
    const appUuid = appUrlMatch ? appUrlMatch[1] : '';
    expect(appUuid).not.toBe('');

    const appRow = queryOneE2eDb<{ id: number; status: string; payment_frequency: string; lease_duration_months: number }>(
      'SELECT id, status, payment_frequency, lease_duration_months FROM rental_applications WHERE uuid = ?',
      [appUuid]
    );
    expect(appRow).not.toBeNull();
    expect(appRow!.status).toBe('submitted');
    expect(appRow!.payment_frequency).toBe('annual');
    expect(Number(appRow!.lease_duration_months)).toBe(24);

    // 8. Commercial Lessor approves viewing & rental application, converts to formal lease, signs & records handover inspection
    await switchActorOtpViaUi(page, { phone: lessorPhone });
    await page.goto('/seller/dashboard', { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Confirm Slot")').first().click();
    await page.waitForLoadState('domcontentloaded');

    await page.goto(`/rental-applications/${appUuid}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Hanna Tesfaye (Tx4 Lessee)');
    await page.locator('button:has-text("Approve")').click();
    await page.locator('button:has-text("Confirm Decision")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Approved/i);

    await page.locator('button:has-text("Convert to Formal Lease")').click();
    await page.waitForURL(/\/leases\/[0-9a-f-]+/i);
    const leaseUrlMatch = page.url().match(/\/leases\/([^/?#]+)/i);
    const leaseUuid = leaseUrlMatch ? leaseUrlMatch[1] : '';
    expect(leaseUuid).not.toBe('');

    await page.locator('button:has-text("Sign as Landlord")').click();
    await page.waitForLoadState('domcontentloaded');

    await page.locator('button:has-text("+ Move-In Inspection")').click();
    await page.locator('#electricity_meter_reading').fill('48210.5');
    await page.locator('#water_meter_reading').fill('1120.0');
    await page.locator('#inspection_notes').fill('Commercial office floor, 4 parking fobs & fiber patch panel verified at handover.');
    await page.locator('button:has-text("Save Inspection")').click();
    await page.waitForLoadState('domcontentloaded');
    await page.locator('button:has-text("Acknowledge Inspection")').click();
    await page.waitForLoadState('domcontentloaded');

    // 9. Lessee bilaterally signs Lease -> Active lease + RentSchedule generated, acknowledges inspection, and settles Cycle #1 online
    await switchActorOtpViaUi(page, { phone: lesseePhone });
    await page.goto(`/leases/${leaseUuid}`, { waitUntil: 'domcontentloaded' });
    await saveTxScreenshot(page, 'tx4-lease-bilateral-signing');
    await page.locator('button:has-text("Sign as Tenant")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Active/i);

    const activeLease = queryOneE2eDb<{ id: number; lease_code: string; status: string; tenant_signed_at: string; landlord_signed_at: string }>(
      'SELECT id, lease_code, status, tenant_signed_at, landlord_signed_at FROM leases WHERE uuid = ?',
      [leaseUuid]
    );
    expect(activeLease?.status).toBe('active');
    expect(activeLease?.tenant_signed_at).toBeTruthy();
    expect(activeLease?.landlord_signed_at).toBeTruthy();

    await page.locator('button:has-text("Acknowledge Inspection")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('Bilaterally Acknowledged');

    await page.goto(`/leases/${leaseUuid}/rent-schedule`, { waitUntil: 'domcontentloaded' });
    await saveTxScreenshot(page, 'tx4-commercial-rent-schedule');

    const scheduleRows = queryE2eDb<{ id: number; period_sequence: number; net_amount_due_etb: number; status: string }>(
      'SELECT id, period_sequence, net_amount_due_etb, status FROM rent_schedules WHERE lease_id = ? ORDER BY period_sequence',
      [activeLease!.id]
    );
    expect(scheduleRows.length).toBeGreaterThan(0);

    // Settle Period #1 via Pay Online -> Telebirr sandbox + HMAC webhook
    const payOnlineHref = await page.locator('a:has-text("Pay Online")').first().getAttribute('href');
    expect(payOnlineHref).toBeTruthy();
    await checkoutAndSettleViaSandboxWebhook(page, payOnlineHref!, {
      method: 'telebirr',
      screenshotPrefix: 'tx4-lease',
    });

    await page.goto(`/leases/${leaseUuid}/rent-schedule`, { waitUntil: 'domcontentloaded' });
    const paidSchedule = queryOneE2eDb<{ status: string; confirmed_paid_etb: number }>(
      'SELECT status, confirmed_paid_etb FROM rent_schedules WHERE id = ?',
      [scheduleRows[0].id]
    );
    expect(paidSchedule?.status).toBe('paid');
    expect(Number(paidSchedule?.confirmed_paid_etb)).toBeGreaterThan(0);

    // 10. Cross-actor authorization isolation
    await switchActorOtpViaUi(page, {
      phone: peerPhone,
      name: 'Peer Outsider (Tx4)',
      role: 'buyer',
    });
    expect((await page.request.get(`/rental-applications/${appUuid}`)).status()).toBe(403);
    expect((await page.request.get(`/leases/${leaseUuid}`)).status()).toBe(403);
    expect((await page.request.get(`/leases/${leaseUuid}/rent-schedule`)).status()).toBe(403);
    expect((await page.request.get(payOnlineHref!)).status()).toBe(403);
  });
});
