import { expect, test } from '@playwright/test';
import { queryE2eDb, queryOneE2eDb, saveTxScreenshot, switchActorOtpApi } from './helpers';

test.describe('RentSchedule Unified Checkout & Sandbox Payment Completion UI', () => {
  test('tenant clicks Proceed with Payment, recovers cleanly on Back navigation, and completes digital payment via sandbox UI', async ({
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
    const landlordPhone = `+25191177${suffix}`;
    const tenantPhone = `+25191188${suffix}`;

    await switchActorOtpApi(page, landlordPhone, `E2E Landlord ${suffix}`, 'property_owner');
    const landlordRow = queryOneE2eDb<{ id: number }>('SELECT id FROM users WHERE phone = ?', [landlordPhone]);
    expect(landlordRow).not.toBeNull();

    await switchActorOtpApi(page, tenantPhone, `E2E Tenant ${suffix}`, 'buyer');
    const tenantRow = queryOneE2eDb<{ id: number }>('SELECT id FROM users WHERE phone = ?', [tenantPhone]);
    expect(tenantRow).not.toBeNull();

    const catRow = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_categories WHERE code = 'RES' LIMIT 1`);
    const typeRow = queryOneE2eDb<{ id: number }>(`SELECT id FROM property_types WHERE code = 'VILLA' LIMIT 1`);
    const propUuid = crypto.randomUUID();
    const leaseUuid = crypto.randomUUID();
    const schedUuid = crypto.randomUUID();

    queryE2eDb(
      `INSERT INTO properties (uuid, property_code, owner_id, category_id, property_type_id, title_en, status, verification_level, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, 'available', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [propUuid, `ETH-E2E-RENT-${suffix}`, landlordRow!.id, catRow!.id, typeRow!.id, `Rent UI Prop ${suffix}`]
    );
    const propRow = queryOneE2eDb<{ id: number }>('SELECT id FROM properties WHERE uuid = ?', [propUuid]);

    queryE2eDb(
      `INSERT INTO leases (uuid, lease_code, property_id, tenant_id, landlord_id, start_date, end_date, monthly_rent_etb, security_deposit_etb, payment_frequency, due_day_of_month, status, tenant_signed_at, landlord_signed_at, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, '2026-12-05', '2027-12-04', 95000, 95000, 'quarterly', 1, 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [leaseUuid, `LSE-E2E-${suffix}`, propRow!.id, tenantRow!.id, landlordRow!.id]
    );
    const leaseRow = queryOneE2eDb<{ id: number }>('SELECT id FROM leases WHERE uuid = ?', [leaseUuid]);

    queryE2eDb(
      `INSERT INTO rent_schedules (uuid, lease_id, period_sequence, period_label, period_start_date, period_end_date, due_date, base_rent_etb, adjustments_amount_etb, net_amount_due_etb, confirmed_paid_etb, outstanding_balance_etb, status, created_at, updated_at)
       VALUES (?, ?, 1, 'Q4 2026 (Dec - Mar)', '2026-12-05', '2027-03-04', '2026-12-01', 285000, 0, 285000, 0, 285000, 'upcoming', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [schedUuid, leaseRow!.id]
    );
    const schedRow = queryOneE2eDb<{ id: number }>('SELECT id FROM rent_schedules WHERE uuid = ?', [schedUuid]);

    const checkoutUrl = `/payments/checkout?payable_type=App%5CDomains%5CRentalFinancial%5CModels%5CRentSchedule&payable_id=${schedRow!.id}`;
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Secure Unified Checkout');

    const proceedBtn = page.getByRole('button', { name: /Proceed with Payment/i });
    await expect(proceedBtn).toBeEnabled();
    await proceedBtn.click();
    await page.waitForURL(/\/payments\/[0-9a-f-]+/i);

    await expect(page.locator('body')).toContainText('Complete Digital Payment');
    await expect(page.getByRole('button', { name: /Authorize & Complete Payment/i })).toBeVisible();

    // Verify browser Back re-enables Proceed button & switching to CBE Birr works cleanly without idempotency conflict
    await page.goBack({ waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/\/payments\/checkout/);
    await expect(proceedBtn).toBeEnabled();

    await page.locator('label:has(input[value="cbe_birr"])').click();
    await proceedBtn.click();
    await page.waitForURL(/\/payments\/[0-9a-f-]+/i);

    await expect(page.locator('body')).toContainText('CBE Birr');
    await saveTxScreenshot(page, 'rent-payment-sandbox-pending');

    // Complete payment directly in UI
    await page.getByRole('button', { name: /Authorize & Complete Payment/i }).click();
    await page.waitForLoadState('domcontentloaded');

    await expect(page.locator('body')).toContainText('successful');
    await expect(page.locator('a:has-text("Official Receipt #RCT-")')).toBeVisible();
    await saveTxScreenshot(page, 'rent-payment-sandbox-confirmed');

    // Official Receipt opens cleanly
    await page.locator('a:has-text("Official Receipt #RCT-")').click();
    await page.waitForURL(/\/rental-receipts\/[0-9a-f-]+/i);
    await expect(page.locator('body')).toContainText('285,000.00');

    // Returning to checkout shows already settled state
    await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('This payment obligation is already settled in full.');

    expect(serverErrors).toEqual([]);
    expect(pageErrors).toEqual([]);
    expect(consoleErrors).toEqual([]);
  });
});
