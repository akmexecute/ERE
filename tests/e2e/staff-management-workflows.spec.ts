import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

test.describe('ERE — Staff Management, Account Provisioning & Employment Lifecycle E2E', () => {
  const screenshotsDir = 'docs/reports/screenshots/staff-management';
  const brainScreenshotsDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/staff-management';

  test.beforeAll(() => {
    if (!fs.existsSync(screenshotsDir)) {
      fs.mkdirSync(screenshotsDir, { recursive: true });
    }
    try {
      if (!fs.existsSync(brainScreenshotsDir)) {
        fs.mkdirSync(brainScreenshotsDir, { recursive: true });
      }
    } catch (e) {
      // ignore
    }
  });

  async function saveScreenshot(page: any, name: string) {
    await page.waitForTimeout(400);
    const p1 = `${screenshotsDir}/${name}.png`;
    await page.screenshot({ path: p1, fullPage: false });
    try {
      const p2 = `${brainOutputDir}/${name}.png`;
      await page.screenshot({ path: p2, fullPage: false });
    } catch (e) {
      // ignore
    }
  }

  const brainOutputDir = brainScreenshotsDir;

  async function loginAsAdmin(page: any, phone: string = '+251911234567') {
    const sendRes = await page.request.post('/auth/otp/send', {
      headers: { 'Accept': 'application/json' },
      data: { phone, purpose: 'login' },
    });
    const sendData = await sendRes.json();
    const code = sendData.debug_code || '187680';

    const verifyRes = await page.request.post('/auth/otp/verify', {
      headers: { 'Accept': 'application/json' },
      data: { phone, code, purpose: 'login' },
    });
    expect(verifyRes.ok()).toBeTruthy();
  }

  test('1. Staff Management Directory & Operational KPIs (Desktop, Tablet, Mobile)', async ({ page }) => {
    // 1440px Desktop
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsAdmin(page);
    await page.goto('/admin/staff');

    await expect(page).toHaveTitle(/Staff Management/i);
    await expect(page.getByRole('heading', { name: 'Staff Management' })).toBeVisible();
    await expect(page.locator('text=Total Staff')).toBeVisible();
    await expect(page.locator('text=Active Staff')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Invite Staff Member' }).first()).toBeVisible();

    await saveScreenshot(page, 'staff-directory-desktop-1440');

    // 768px Tablet
    await page.setViewportSize({ width: 768, height: 1024 });
    await page.goto('/admin/staff');
    await expect(page.getByRole('heading', { name: 'Staff Management' })).toBeVisible();
    await saveScreenshot(page, 'staff-directory-tablet-768');

    // 390px Mobile
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/staff');
    await expect(page.getByRole('heading', { name: 'Staff Management' })).toBeVisible();
    await saveScreenshot(page, 'staff-directory-mobile-390');
  });

  test('2. Staff Account Provisioning Form with Direct Handover Selected', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsAdmin(page);
    await page.goto('/admin/staff/create');

    await expect(page.getByRole('heading', { name: 'Invite Staff Member' })).toBeVisible();
    await expect(page.locator('text=Personal Information').first()).toBeVisible();
    await expect(page.locator('text=Department & Role').first()).toBeVisible();
    await expect(page.locator('text=Provisioning Method').first()).toBeVisible();

    // Verify Direct Temporary Password Handover option is present and checked
    const directRadio = page.locator('input[value="temporary_password"]');
    await expect(directRadio).toBeVisible();
    await expect(directRadio).toBeChecked();

    await saveScreenshot(page, 'staff-provisioning-form-desktop');
  });

  test('3. End-to-End Account Provisioning, One-Time Handover Modal & First-Login Password Change', async ({ page, context }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsAdmin(page);

    const randomSuffix = Math.floor(Math.random() * 89999 + 10000);
    const workEmail = `staff.e2e.${randomSuffix}@ethioproperty.et`;
    const employeePhone = `0911${randomSuffix}`;

    // Step A: Admin provisions staff account
    await page.goto('/admin/staff/create');

    await page.fill('input[name="first_name"]', 'Henok');
    await page.fill('input[name="middle_name"]', 'Girma');
    await page.fill('input[name="last_name"]', 'Tadesse');
    await page.fill('input[name="work_email"]', workEmail);
    await page.fill('input[name="phone"]', employeePhone);
    await page.selectOption('select[name="department"]', 'Verification');

    // Click "Review & Provision Account"
    await page.click('button:has-text("Review & Provision Account")');

    // Summary modal appears
    await expect(page.locator('text=Confirm Staff Account Provisioning')).toBeVisible();
    await expect(page.getByText('Direct Temporary Password Handover', { exact: true })).toBeVisible();

    // Confirm & Generate
    await page.click('button:has-text("Confirm & Generate Credentials")');

    // Step B: Redirects to show profile with One-Time Handover Modal
    await expect(page).toHaveURL(/admin\/staff\/\d+/);
    await expect(page.locator('text=Secure Temporary Credential Handover')).toBeVisible();
    await expect(page.locator('text=Displayed ONCE').first()).toBeVisible();
    await expect(page.locator('text=Valid for 24 Hours').first()).toBeVisible();

    // Extract temporary password from modal
    const tempPasswordElement = page.locator('#tempPasswordText');
    await expect(tempPasswordElement).toBeVisible();
    const tempPassword = (await tempPasswordElement.innerText()).trim();
    expect(tempPassword.length).toBeGreaterThanOrEqual(14);

    // Save screenshot of the One-Time Handover Modal
    await saveScreenshot(page, 'staff-one-time-handover-modal');

    // Close the handover modal
    await page.click('button:has-text("I Have Securely Copied & Handed Over These Credentials")');
    await expect(page.locator('text=Secure Temporary Credential Handover')).toBeHidden();

    // Step C: Log out administrator
    await context.clearCookies();

    // Step D: Employee logs in with work email + temporary password
    await page.goto('/login');

    // If in OTP mode or password mode, handle login
    const emailInput = page.locator('input[name="email"]').first();
    if (await emailInput.isVisible()) {
      await emailInput.fill(workEmail);
      await page.fill('input[name="password"]', tempPassword);
      await page.click('button[type="submit"]:has-text("Sign in"), button[type="submit"]:has-text("Sign In")');
    } else {
      // Open Staff login toggle in OTP mode
      await page.click('button:has-text("Staff & Team Member Login")');
      await page.fill('input[placeholder="employee@ethioclick.et"]', workEmail);
      await page.fill('input[placeholder="Enter your password"]', tempPassword);
      await page.click('button:has-text("Sign In with Work Credentials")');
    }

    // Step E: Quarantined to Mandatory Password Change
    await expect(page).toHaveURL(/\/staff\/password-change/);
    await expect(page.getByRole('heading', { name: 'Establish Permanent Password' })).toBeVisible();

    // Capture responsive views of password change page
    await saveScreenshot(page, 'staff-password-change-desktop-1440');

    await page.setViewportSize({ width: 768, height: 1024 });
    await saveScreenshot(page, 'staff-password-change-tablet-768');

    await page.setViewportSize({ width: 390, height: 844 });
    await saveScreenshot(page, 'staff-password-change-mobile-390');

    // Step F: Test middleware quarantine - cannot navigate to dashboard directly
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/staff\/password-change/);

    // Step G: Establish permanent password
    await page.setViewportSize({ width: 1440, height: 900 });
    const newPermanentPass = 'EthioSecurePermanentPass2026!#';

    await page.fill('input[name="current_password"]', tempPassword);
    await page.fill('input[name="password"]', newPermanentPass);
    await page.fill('input[name="password_confirmation"]', newPermanentPass);

    await page.click('button:has-text("Establish Permanent Password & Access Platform")');

    // Step H: Successfully authenticated into platform
    await expect(page).not.toHaveURL(/\/staff\/password-change/);
    await saveScreenshot(page, 'staff-activated-workspace-desktop');
  });
});
