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

test.describe('Transaction 5 — Residential Property Renting (FOR_RENT / RENT)', () => {
  const landlordPhone = '+251911650501';
  const tenantPhone = '+251911650502';
  const peerPhone = '+251911650503';
  const titleEn = 'Tx5 Kazanchis Modern 3BR Serviced Residence';

  test('Full landlord-to-tenant rental lifecycle with application screening, bilateral lease execution, manual receipt confirmation, online payment & maintenance ticket workflow', async ({
    page,
  }) => {
    // 1. Register & KYC-verify Landlord 01
    await switchActorOtpViaUi(page, {
      phone: landlordPhone,
      name: 'Abebech Worku (Tx5 Landlord)',
      role: 'property_owner',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX5-LLD-5001',
      nationalIdType: 'fayda',
    });

    // 2. Create FOR_RENT residential apartment listing via 5-step wizard
    const created = await createListingViaWizardUi(page, {
      wizardType: 'rent',
      categoryCode: 'RES',
      propertyTypeCode: 'APT',
      areaBasis: 'building_area',
      titleEn,
      titleAm: 'በካዛንቺስ ዘመናዊ 3 መኝታ ቤት አፓርታማ ለኪራይ',
      descriptionEn:
        'Bright 3-bedroom residential apartment in Kazanchis with elevator access, backup water reservoir, balcony skyline view, and dedicated parking.',
      landAreaSqm: '180',
      buildingAreaSqm: '145',
      bedrooms: '3',
      bathrooms: '2',
      floors: '1',
      parkingSpaces: '1',
      priceEtb: '42000',
      pricePeriod: 'per_month',
      screenshotPrefix: 'tx5-landlord',
    });

    // 3. Moderator inspects & approves listing
    await approveListingAsModeratorViaUi(page, created.listingCode);
    const listingRow = queryOneE2eDb<{ status: string; transaction_mode: string; price_period: string }>(
      'SELECT status, transaction_mode, price_period FROM listings WHERE id = ?',
      [created.listingId]
    );
    expect(listingRow?.status).toBe('published');
    expect(listingRow?.transaction_mode).toBe('RENT');
    expect(listingRow?.price_period).toBe('per_month');

    // 4. Register & KYC-verify Tenant 01
    await switchActorOtpViaUi(page, {
      phone: tenantPhone,
      name: 'Yohannes Kebede (Tx5 Tenant)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX5-TEN-5002',
      nationalIdType: 'fayda',
    });

    // 5. Tenant searches FOR_RENT listings, inspects property, submits rental application
    await page.goto('/search?mode=RENT', { waitUntil: 'domcontentloaded' });
    await page.locator(`a[href*="/listings/${created.slug}"]`).first().click();
    await page.waitForURL(new RegExp(`/listings/${created.slug}`));
    await expect(page.locator('h1')).toContainText(titleEn);
    await expect(page.locator('body')).toContainText('Apply to Rent');
    await saveTxScreenshot(page, 'tx5-tenant-listing-detail');

    await page.locator('a[href*="/rental-applications/create"]:has-text("Apply to Rent")').click();
    await page.waitForURL(/\/rental-applications\/create/);

    await page.locator('select[name="lease_duration_months"]').selectOption('12');
    await page.locator('input[name="proposed_monthly_rent_etb"]').fill('42000');
    await page.locator('select[name="payment_frequency"]').selectOption('monthly');
    await page.locator('input[name="occupant_count"]').fill('3');
    await page
      .locator('textarea[name="applicant_message"]')
      .fill('Relocating family of 3 seeking 12-month Kazanchis residence with monthly ETB settlement.');
    await page.locator('button[type="submit"]:has-text("Application")').click();
    await page.waitForURL(/\/rental-applications\/[0-9a-f-]+/i);

    const appUuid = page.url().match(/\/rental-applications\/([^/?#]+)/i)?.[1] || '';
    expect(appUuid).not.toBe('');

    // 6. Landlord reviews & approves application -> converts to formal Lease & signs first
    await switchActorOtpViaUi(page, { phone: landlordPhone });
    await page.goto('/rental-applications', { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Received from Prospective Tenants")').click();
    await expect(page.locator('body')).toContainText(titleEn);

    await page.goto(`/rental-applications/${appUuid}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Approve")').click();
    await page.locator('#notes').fill('Income & National ID verified cleanly.');
    await page.locator('button:has-text("Confirm Decision")').click();
    await page.waitForLoadState('domcontentloaded');

    await page.locator('button:has-text("Convert to Formal Lease")').click();
    await page.waitForURL(/\/leases\/[0-9a-f-]+/i);
    const leaseUuid = page.url().match(/\/leases\/([^/?#]+)/i)?.[1] || '';
    expect(leaseUuid).not.toBe('');

    await page.locator('button:has-text("Sign as Landlord")').click();
    await page.waitForLoadState('domcontentloaded');

    // 7. Tenant signs Lease -> Active Lease & 12 monthly RentSchedule periods generated
    await switchActorOtpViaUi(page, { phone: tenantPhone });
    await page.goto(`/leases/${leaseUuid}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Sign as Tenant")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Active/i);

    const leaseRow = queryOneE2eDb<{ id: number; lease_code: string; status: string }>(
      'SELECT id, lease_code, status FROM leases WHERE uuid = ?',
      [leaseUuid]
    );
    expect(leaseRow?.status).toBe('active');

    const schedules = queryE2eDb<{ id: number; uuid: string; period_sequence: number; net_amount_due_etb: number }>(
      'SELECT id, uuid, period_sequence, net_amount_due_etb FROM rent_schedules WHERE lease_id = ? ORDER BY period_sequence',
      [leaseRow!.id]
    );
    expect(schedules.length).toBeGreaterThanOrEqual(2);

    // 8. Tenant records Month #1 bank/CBE manual payment submission & settles Month #2 online via Telebirr sandbox
    await page.goto(`/leases/${leaseUuid}/rent-schedule`, { waitUntil: 'domcontentloaded' });
    await saveTxScreenshot(page, 'tx5-rent-schedule-initial');

    await page.locator('button:has-text("Record Payment")').first().click();
    await page.locator('select[name="payment_method"]').selectOption('bank_transfer');
    await page.locator('#provider_reference').fill('CBE-FT-2026-88412');
    await page.locator('#notes').fill('Month 1 rent wire transfer submitted.');
    await page.locator('button:has-text("Submit Payment Record")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText('recorded and pending landlord confirmation');

    const manualRentalPayment = queryOneE2eDb<{ provider_reference: string; status: string }>(
      'SELECT provider_reference, status FROM rental_payments WHERE lease_id = ? ORDER BY id DESC LIMIT 1',
      [leaseRow!.id]
    );
    expect(manualRentalPayment?.provider_reference).toBe('CBE-FT-2026-88412');

    // Settle Period #2 via "Pay Online ->" Telebirr checkout + signed webhook
    const payOnlineLinks = page.locator('a:has-text("Pay Online")');
    const secondPeriodPayHref = await payOnlineLinks.nth(1).getAttribute('href');
    expect(secondPeriodPayHref).toBeTruthy();
    await checkoutAndSettleViaSandboxWebhook(page, secondPeriodPayHref!, {
      method: 'telebirr',
      screenshotPrefix: 'tx5-rent',
    });

    // 9. Tenant opens Maintenance Ticket for active leased property
    await page.goto(`/maintenance/create?property_id=${created.propertyId}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Report a Maintenance Issue');
    await page.locator('select[name="category"]').selectOption('plumbing');
    await page.locator('select[name="priority"]').selectOption('high');
    await page.locator('input[name="title"]').fill('Master bathroom water heater pressure valve drip');
    await page.locator('textarea[name="description"]').fill('Slow steady drip at pressure relief valve requiring seal replacement.');
    await page.locator('button:has-text("Submit Maintenance Ticket")').click();
    await page.waitForURL(/\/maintenance\/[0-9a-f-]+/i);

    const ticketUuid = page.url().match(/\/maintenance\/([^/?#]+)/i)?.[1] || '';
    expect(ticketUuid).not.toBe('');
    await saveTxScreenshot(page, 'tx5-maintenance-ticket-open');

    // 10. Landlord confirms Month #1 manual payment -> generates official RentalReceipt AND resolves maintenance ticket
    await switchActorOtpViaUi(page, { phone: landlordPhone });
    await page.goto(`/leases/${leaseUuid}/rent-schedule`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Confirm Receipt")').first().click();
    await page.waitForLoadState('domcontentloaded');
    await saveTxScreenshot(page, 'tx5-rent-schedule-confirmed');

    const schedule1 = queryOneE2eDb<{ status: string; confirmed_paid_etb: number }>(
      'SELECT status, confirmed_paid_etb FROM rent_schedules WHERE id = ?',
      [schedules[0].id]
    );
    const schedule2 = queryOneE2eDb<{ status: string; confirmed_paid_etb: number }>(
      'SELECT status, confirmed_paid_etb FROM rent_schedules WHERE id = ?',
      [schedules[1].id]
    );
    expect(schedule1?.status).toBe('paid');
    expect(schedule2?.status).toBe('paid');

    const receiptRow = queryOneE2eDb<{ uuid: string; receipt_number: string }>(
      `SELECT rr.uuid, rr.receipt_number
       FROM rental_receipts rr
       JOIN rental_payments rp ON rp.id = rr.rental_payment_id
       WHERE rp.lease_id = ?
       ORDER BY rr.id DESC LIMIT 1`,
      [leaseRow!.id]
    );
    expect(receiptRow).not.toBeNull();
    await page.goto(`/rental-receipts/${receiptRow!.uuid}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText(receiptRow!.receipt_number);
    await saveTxScreenshot(page, 'tx5-official-rental-receipt');

    // Landlord transitions maintenance ticket: open -> in_progress -> completed
    await page.goto(`/maintenance/${ticketUuid}`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("Start Work")').click();
    await page.locator('textarea[name="notes"]').fill('Dispatching plumber to Kazanchis apartment.');
    await page.locator('button:has-text("Confirm Transition")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/In Progress/i);

    await page.locator('button:has-text("Complete Work Order")').click();
    await page.locator('input[name="actual_cost_etb"]').fill('1450.00');
    await page.locator('textarea[name="resolution_notes"]').fill('Replaced pressure relief gasket and tested tank pressure.');
    await page.locator('button:has-text("Confirm Transition")').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/Completed/i);

    const ticketRow = queryOneE2eDb<{ status: string; actual_cost_etb: number }>(
      'SELECT status, actual_cost_etb FROM maintenance_requests WHERE uuid = ?',
      [ticketUuid]
    );
    expect(ticketRow?.status).toBe('completed');
    expect(Number(ticketRow?.actual_cost_etb)).toBe(1450);

    // 11. Cross-actor isolation check
    await switchActorOtpViaUi(page, {
      phone: peerPhone,
      name: 'Peer Outsider (Tx5)',
      role: 'buyer',
    });
    expect((await page.request.get(`/leases/${leaseUuid}`)).status()).toBe(403);
    expect((await page.request.get(`/rental-receipts/${receiptRow!.uuid}`)).status()).toBe(403);
    expect((await page.request.get(`/maintenance/${ticketUuid}`)).status()).toBe(403);
  });
});
