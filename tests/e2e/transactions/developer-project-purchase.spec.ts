import { test, expect } from '@playwright/test';
import {
  checkoutAndSettleViaSandboxWebhook,
  completeNationalIdVerificationViaUi,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  switchActorOtpViaUi,
} from './helpers';

test.describe('Transaction 6 — Real Estate Developer Off-Plan Project Purchase (Proclamation No. 1357/2024)', () => {
  const developerPhone = '+251911880033';
  const buyerPhone = '+251911660601';
  const secondBuyerPhone = '+251911660602';
  const projectTitle = 'Tx6 Skyline Heritage Residences';

  test('Full developer project launch, unit stacking matrix hold, concurrent double-booking block, off-plan contract conversion, manual bank verification & digital Telebirr settlement', async ({
    page,
    browser,
  }) => {
    // 1. Developer logs in via OTP & creates new off-plan Development Project
    await switchActorOtpViaUi(page, { phone: developerPhone });
    await page.goto('/projects/create', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1')).toContainText('Create New Development Project');

    await page.locator('input[name="title_en"]').fill(projectTitle);
    await page.locator('input[name="title_am"]').fill('ስካይላይን ሄሪቴጅ የመኖሪያ ልማት ፕሮጀክት');
    await page
      .locator('textarea[name="description_en"]')
      .fill(
        'Flagship off-plan residential development in Bole built to Eurocode 8 seismic standards with compliant project escrow accounts and staged construction milestones.'
      );
    await page.locator('input[name="land_area_sqm"]').fill('4200');
    await page.locator('input[name="building_permit_number"]').fill('AA/CON/BP-2026-8801');
    await page.locator('input[name="expected_completion_date"]').fill('2028-12-31');
    await page.locator('input[name="overall_progress_pct"]').fill('25.0');
    await saveTxScreenshot(page, 'tx6-developer-project-create');

    await page.locator('button:has-text("Create Development Project")').click();
    await page.waitForURL(/\/projects\/[^/]+\/manage/i, { timeout: 25000 });

    const manageUrl = page.url();
    const projectSlug = manageUrl.match(/\/projects\/([^/]+)\/manage/i)?.[1] || '';
    expect(projectSlug).not.toBe('');

    const projectRow = queryOneE2eDb<{ id: number; project_code: string; slug: string }>(
      'SELECT id, project_code, slug FROM development_projects WHERE slug = ?',
      [projectSlug]
    );
    expect(projectRow).not.toBeNull();

    // Verify default 100% DeveloperPaymentPlan & installments were auto-seeded on creation
    const planInstallments = queryE2eDb<{ id: number; sequence_number: number; percentage: number }>(
      `SELECT dpi.id, dpi.sequence_number, dpi.percentage
       FROM payment_plan_installments dpi
       JOIN developer_payment_plans dpp ON dpp.id = dpi.payment_plan_id
       WHERE dpp.project_id = ?
       ORDER BY dpi.sequence_number`,
      [projectRow!.id]
    );
    expect(planInstallments.length).toBeGreaterThanOrEqual(2);
    const totalPlanPct = planInstallments.reduce((acc, row) => acc + Number(row.percentage), 0);
    expect(totalPlanPct).toBe(100);

    // 2. Developer registers official project destination bank account on Tab 3
    await page.locator('button:has-text("3. Developer Payment Accounts")').click();
    await page.locator('input[placeholder*="Primary Operations"]').fill('Tx6 Escrow Operations');
    await page.locator('input[placeholder*="Commercial Bank of Ethiopia"]').fill('Commercial Bank of Ethiopia');
    await page.locator('input[placeholder*="Legal registered company name"]').fill('Entoto Heights Developers S.C.');
    await page.locator('input[placeholder*="1000123456789"]').fill('1000998877665');
    await page.locator('input[placeholder*="Bole Medhanialem Branch"]').fill('Bole Corporate Branch');
    await page
      .locator('textarea[placeholder*="Specify Unit Number"]')
      .fill('Include unit code and contract reference on CBE transfer narrative.');
    await page.locator('button:has-text("Register Payment Destination Account")').click();
    await expect(page.locator('body')).toContainText('1000998877665', { timeout: 15000 });

    // 3. Developer adds 2 residential off-plan units on Tab 5 (Unit Inventory Management)
    await page.locator('button:has-text("5. Unit Inventory Management")').click();
    await page.locator('input[name="unit_number"]').fill('A-301');
    await page.locator('select[name="unit_type"]').selectOption('2br');
    await page.locator('input[name="floor_number"]').fill('3');
    await page.locator('input[name="area_sqm"]').fill('125');
    await page.locator('input[name="bedrooms"]').fill('2');
    await page.locator('input[name="bathrooms"]').fill('2');
    await page.locator('input[name="price_etb"]').fill('9500000');
    await page.locator('button:has-text("+ Add Unit to Inventory")').click();
    await page.waitForLoadState('domcontentloaded');

    await page.locator('button:has-text("5. Unit Inventory Management")').click();
    await page.locator('input[name="unit_number"]').fill('A-302');
    await page.locator('select[name="unit_type"]').selectOption('3br');
    await page.locator('input[name="floor_number"]').fill('3');
    await page.locator('input[name="area_sqm"]').fill('160');
    await page.locator('input[name="bedrooms"]').fill('3');
    await page.locator('input[name="bathrooms"]').fill('3');
    await page.locator('input[name="price_etb"]').fill('12000000');
    await page.locator('button:has-text("+ Add Unit to Inventory")').click();
    await page.waitForLoadState('domcontentloaded');

    const unit301 = queryOneE2eDb<{ id: number; status: string; price_etb: number }>(
      'SELECT id, status, price_etb FROM project_units WHERE project_id = ? AND unit_number = ?',
      [projectRow!.id, 'A-301']
    );
    expect(unit301?.status).toBe('available');
    await saveTxScreenshot(page, 'tx6-developer-manage-inventory');

    // 4. Register & KYC-verify Buyer 03
    await switchActorOtpViaUi(page, {
      phone: buyerPhone,
      name: 'Dawit Haile (Tx6 Off-Plan Buyer)',
      role: 'buyer',
    });
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: 'FAN-TX6-BUY-6001',
      nationalIdType: 'fayda',
    });

    // 5. Buyer 03 opens project matrix, inspects Unit A-301 & places 15-minute reservation hold
    await page.goto(`/projects/${projectSlug}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('main h1')).toContainText(projectTitle);
    await page.locator('button:has-text("A-301")').first().click();
    await expect(page.locator('button:has-text("Reserve Unit (15-Min Hold)")')).toBeVisible();
    await saveTxScreenshot(page, 'tx6-buyer-matrix-selected');

    await page.locator('button:has-text("Reserve Unit (15-Min Hold)")').click();
    await expect(page.locator('text=Lock Unit Reservation Hold')).toBeVisible();
    await page.locator('input[x-model="statutoryConsent"]').check();
    await page.locator('button:has-text("Confirm 15-Minute Hold")').click();
    await expect(page.locator('text=Priority Hold Active')).toBeVisible({ timeout: 15000 });
    await saveTxScreenshot(page, 'tx6-buyer-reservation-hold-active');

    const activeReservation = queryOneE2eDb<{ id: number; reservation_code: string; status: string }>(
      'SELECT id, reservation_code, status FROM unit_reservations WHERE project_unit_id = ? ORDER BY id DESC LIMIT 1',
      [unit301!.id]
    );
    expect(activeReservation?.status).toBe('reserved');

    const reservedUnit = queryOneE2eDb<{ status: string }>(
      'SELECT status FROM project_units WHERE id = ?',
      [unit301!.id]
    );
    expect(reservedUnit?.status).toBe('reserved');

    // 6. Concurrent Double-Reservation Prevention: Second Buyer in isolated context is blocked (409 Conflict)
    const secondContext = await browser.newContext();
    const secondBuyerPage = await secondContext.newPage();
    try {
      await switchActorOtpViaUi(secondBuyerPage, {
        phone: secondBuyerPhone,
        name: 'Concurrent Second Buyer (Tx6)',
        role: 'buyer',
      });
      await completeNationalIdVerificationViaUi(secondBuyerPage, {
        nationalIdNumber: 'FAN-TX6-BUY-6002',
        nationalIdType: 'fayda',
      });
      await secondBuyerPage.goto(`/projects/${projectSlug}`, { waitUntil: 'domcontentloaded' });
      await secondBuyerPage.locator('button:has-text("A-301")').first().click();
      await expect(secondBuyerPage.locator('body')).toContainText(/Unit is currently/i);

      const csrfToken = await secondBuyerPage.evaluate(
        () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      );
      const conflictRes = await secondBuyerPage.request.post(`/api/v1/units/${unit301!.id}/reserve`, {
        headers: {
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        data: {
          idempotency_key: `TX6-CONFLICT-${Date.now()}`,
          deposit_percentage: 10,
          hold_minutes: 15,
        },
      });
      expect(conflictRes.status()).toBe(409);

      // Cross-actor isolation check while context is authenticated as second buyer
      expect((await secondBuyerPage.request.get(`/projects/${projectSlug}/manage`)).status()).toBe(403);
      const unauthorizedConvertRes = await secondBuyerPage.request.post(
        `/api/v1/reservations/${activeReservation!.id}/convert`,
        {
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
          data: { disclosure_accepted: true, disclosure_version: 'v1.0-proc1357' },
        }
      );
      expect(unauthorizedConvertRes.status()).toBe(403);
    } finally {
      await secondContext.close();
    }

    // 7. Buyer 03 accepts Statutory Off-Plan Disclosures & converts reservation to binding Sales Contract
    await page.locator('input[x-model="contractDisclosureAccepted"]').check();
    await page.locator('button:has-text("Convert to Sales Contract")').click();
    await expect(page.locator('text=Contract Executed')).toBeVisible({ timeout: 15000 });
    await saveTxScreenshot(page, 'tx6-buyer-contract-executed');

    const contractRow = queryOneE2eDb<{
      id: number;
      contract_code: string;
      status: string;
      contract_price_etb: number;
      deposit_paid_etb: number;
      balance_payable_etb: number;
    }>(
      'SELECT id, contract_code, status, contract_price_etb, deposit_paid_etb, balance_payable_etb FROM developer_sales_contracts WHERE reservation_id = ?',
      [activeReservation!.id]
    );
    expect(contractRow?.status).toBe('active');
    expect(Number(contractRow?.contract_price_etb)).toBe(9500000);

    const contractedUnit = queryOneE2eDb<{ status: string }>(
      'SELECT status FROM project_units WHERE id = ?',
      [unit301!.id]
    );
    expect(contractedUnit?.status).toBe('contracted');

    // 8A. Option B: Buyer submits manual bank transfer slip for Developer verification
    await page.locator('input[placeholder*="CBE-TX"]').fill('CBE-TX6-990123');
    await page.locator('button:has-text("Submit Transfer Proof for Developer Verification")').click();
    await expect(page.locator('body')).toContainText('Payment claim recorded', { timeout: 15000 });

    // 8B. Option A: Buyer proceeds to Digital Gateway Checkout -> settles 500,000 ETB installment via Telebirr webhook
    await page.locator('button:has-text("Option A: Digital Gateway")').click();
    const gatewayHref = await page.locator('a:has-text("Proceed to Gateway Checkout")').getAttribute('href');
    expect(gatewayHref).toBeTruthy();
    await checkoutAndSettleViaSandboxWebhook(page, gatewayHref!, {
      method: 'telebirr',
      customAmount: '500000',
      screenshotPrefix: 'tx6-contract',
    });

    // 9. Developer verifies Option B manual transfer claim on /projects/{slug}/manage -> Tab 4
    await switchActorOtpViaUi(page, { phone: developerPhone });
    await page.goto(`/projects/${projectSlug}/manage`, { waitUntil: 'domcontentloaded' });
    await page.locator('button:has-text("4. Sales Contracts & Amendments")').click();
    await expect(page.locator('body')).toContainText('CBE-TX6-990123');
    await saveTxScreenshot(page, 'tx6-developer-verify-manual-claim');
    await page.locator('button:has-text("Approve")').first().click();
    await expect(page.locator('body')).toContainText('Payment verified', { timeout: 15000 });

    const finalContract = queryOneE2eDb<{ deposit_paid_etb: number; balance_payable_etb: number }>(
      'SELECT deposit_paid_etb, balance_payable_etb FROM developer_sales_contracts WHERE id = ?',
      [contractRow!.id]
    );
    expect(Number(finalContract?.deposit_paid_etb)).toBeGreaterThan(500000);
    expect(Number(finalContract?.balance_payable_etb)).toBeLessThan(9000000);
  });
});
