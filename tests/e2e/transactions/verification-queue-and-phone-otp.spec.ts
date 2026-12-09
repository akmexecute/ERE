import { expect, test } from '@playwright/test';
import {
  completeNationalIdVerificationViaUi,
  queryE2eDb,
  queryOneE2eDb,
  saveTxScreenshot,
  STAFF_ACTORS,
  switchActorOtpApi,
} from './helpers';

test.describe('Identity Inline Phone OTP & Staff Verification Queue', () => {
  test('password-mode user verifies phone OTP on /identity/verify and verification officer inspects & approves KYC', async ({
    page,
  }) => {
    const pageErrors: string[] = [];
    const consoleErrors: string[] = [];
    const serverErrors: string[] = [];

    await page.route(/https:\/\/fonts\.(googleapis|gstatic)\.com\//, (route) =>
      route.fulfill({ status: 200, contentType: 'text/css', body: '' })
    );

    page.on('pageerror', (err) => {
      pageErrors.push(err.message);
    });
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

    const uniqueSuffix = String(Date.now()).slice(-4);
    const applicantPhone = `+25195352${uniqueSuffix}`;
    const applicantName = `Kyc Landlord ${uniqueSuffix}`;
    const fanNumber = `FAN-9000-${uniqueSuffix}-1234`;

    // Ensure officer actor exists and has verification_officer role in ere-e2e.sqlite
    await switchActorOtpApi(page, STAFF_ACTORS.officer, 'Officer Verification E2E');
    queryE2eDb(
      `INSERT OR IGNORE INTO user_roles (user_id, role_id)
       SELECT u.id, r.id
       FROM users u, roles r
       WHERE u.phone = ? AND r.slug = 'verification_officer'`,
      [STAFF_ACTORS.officer]
    );

    // Log in applicant & submit Fayda front/back identification
    await switchActorOtpApi(page, applicantPhone, applicantName, 'property_owner');
    await completeNationalIdVerificationViaUi(page, {
      nationalIdNumber: fanNumber,
      nationalIdType: 'fayda',
    });

    // Simulate password-mode registered user whose phone_verified_at is null while Fayda docs are already uploaded
    const originalModeRow = queryOneE2eDb<{ value_json: string }>(
      `SELECT value_json FROM system_settings WHERE key = 'auth_primary_mode' LIMIT 1`
    );

    try {
      queryE2eDb(
        `UPDATE users SET phone_verified_at = NULL WHERE phone = ?`,
        [applicantPhone]
      );
      queryE2eDb(
        `UPDATE system_settings SET value_json = '{"value":"password"}' WHERE key = 'auth_primary_mode'`
      );

      // Navigate back to /identity/verify as applicant
      await page.goto('/identity/verify?action=sign_lease&redirect=/dashboard', {
        waitUntil: 'domcontentloaded',
      });

      await expect(page.locator('text=Telephone Unverified')).toBeVisible({ timeout: 15000 });
      await expect(page.locator('#inline_phone_input')).toHaveValue(applicantPhone);

      await page.locator('button:has-text("Send SMS Code")').click();

      const fillDebugBtn = page.locator('button:has-text("SMS Test Code:")');
      await expect(fillDebugBtn).toBeVisible({ timeout: 15000 });
      await fillDebugBtn.click();

      await saveTxScreenshot(page, 'identity-verify-phone-otp');

      await page.locator('button:has-text("Confirm Code")').click();

      await expect(page.locator('text=Telephone Verified via OTP:')).toBeVisible({ timeout: 15000 });
      await expect(page.locator('a:has-text("Continue to Transaction")')).toBeVisible({ timeout: 15000 });

      const verifiedUser = queryOneE2eDb<{ phone_verified_at: string | null }>(
        `SELECT phone_verified_at FROM users WHERE phone = ? LIMIT 1`,
        [applicantPhone]
      );
      expect(verifiedUser?.phone_verified_at).toBeTruthy();
    } finally {
      // Restore auth_primary_mode so OTP login stays available for officer login & other specs
      if (originalModeRow?.value_json) {
        queryE2eDb(
          `UPDATE system_settings SET value_json = ? WHERE key = 'auth_primary_mode'`,
          [originalModeRow.value_json]
        );
      } else {
        queryE2eDb(
          `UPDATE system_settings SET value_json = '{"value":"otp"}' WHERE key = 'auth_primary_mode'`
        );
      }
    }

    // Officer signs in, opens /admin/dashboard, navigates to Verification Queue
    await switchActorOtpApi(page, STAFF_ACTORS.officer, 'Officer Verification E2E');
    await page.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('a:has-text("Open Review Queue")')).toBeVisible({ timeout: 15000 });
    await page.locator('a:has-text("Open Review Queue")').click();
    await page.waitForURL(/\/admin\/verifications/, { timeout: 15000 });

    // Search applicant by phone
    await page.locator('input[name="search"]').fill(applicantPhone);
    await page.locator('button:has-text("Search")').click();
    await page.waitForLoadState('domcontentloaded');

    const applicantRow = page.locator(`tr:has-text("${applicantName}")`).first();
    await expect(applicantRow).toBeVisible({ timeout: 15000 });
    await saveTxScreenshot(page, 'verification-queue-index');

    await applicantRow.locator('a:has-text("Inspect & Decide")').click();
    await page.waitForURL(/\/admin\/verifications\/[0-9a-f-]+/i, { timeout: 15000 });

    await expect(page.locator('body')).toContainText(fanNumber);
    await expect(page.locator('body')).toContainText('Submitted Vault Documents');

    // Assert both inline signed Fayda document previews actually render as valid images
    const previewImgs = page.locator('img[alt*="National ID / Fayda"]');
    await expect(previewImgs).toHaveCount(2, { timeout: 15000 });
    for (let i = 0; i < 2; i++) {
      const loaded = await previewImgs.nth(i).evaluate(
        (img: HTMLImageElement) => img.complete && img.naturalWidth > 0
      );
      expect(loaded).toBeTruthy();
    }

    await saveTxScreenshot(page, 'verification-queue-inspect');

    // Approve KYC submission cleanly
    await page.locator('select[name="granted_level"]').selectOption('2');
    await page.locator('select[name="badge_code"]').selectOption('verified_seller');
    await page.locator('textarea[name="reason"]').fill('Verified Fayda card imagery and confirmed FAN number.');
    await page.locator('button:has-text("Record Officer Decision")').click();
    await page.waitForLoadState('domcontentloaded');

    await expect(page.locator('body')).toContainText('Verification approved and trust level granted.');

    const updatedUser = queryOneE2eDb<{
      verification_level: number;
      identity_verified_at: string | null;
    }>(`SELECT verification_level, identity_verified_at FROM users WHERE phone = ? LIMIT 1`, [applicantPhone]);

    expect(Number(updatedUser?.verification_level)).toBe(2);
    expect(updatedUser?.identity_verified_at).toBeTruthy();

    expect(serverErrors).toEqual([]);
    expect(pageErrors).toEqual([]);
    expect(consoleErrors).toEqual([]);
  });
});
