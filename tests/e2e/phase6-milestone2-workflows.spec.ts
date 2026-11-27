import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

test.describe('Phase 6 Milestone 2 — Modules 37 & 38 Comprehensive E2E Workflows', () => {
  const screenshotsDir = 'docs/reports/screenshots/phase-6-milestone-2';
  const brainScreenshotsDir = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/phase-6-milestone-2';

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
    await page.screenshot({ path: `${screenshotsDir}/${name}.png`, fullPage: false });
    try {
      await page.screenshot({ path: `${brainScreenshotsDir}/${name}.png`, fullPage: false });
    } catch (e) {
      // ignore
    }
  }

  /*
  |--------------------------------------------------------------------------
  | 1. Experience & Tourism Marketplace Discovery & Detail View
  |--------------------------------------------------------------------------
  */
  test('1. Experience Marketplace browses, filters, inspects slots and verifies reactive pricing', async ({ page }) => {
    await page.goto('/experiences');
    await expect(page).toHaveTitle(/Experiences.*EthioProperty|EthioProperty/i);

    // Verify presence of header hero and categories
    await expect(page.locator('h1')).toContainText(/Discover Ethiopia|Experiences/i);

    // Filter by Coffee Ceremony
    await page.selectOption('select[name="category"]', 'coffee_ceremony');
    await page.click('button:has-text("Filter Results")');
    await page.waitForLoadState('networkidle');

    // Confirm coffee ceremony experience card is visible
    const coffeeCard = page.locator('text=Authentic Three-Round Ethiopian Coffee Ceremony');
    await expect(coffeeCard).toBeVisible();

    await saveScreenshot(page, 'experiences-marketplace-desktop-1440');

    // Mobile viewport check
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(coffeeCard).toBeVisible();
    await saveScreenshot(page, 'experiences-mobile-390');

    // Reset to desktop viewport
    await page.setViewportSize({ width: 1280, height: 800 });

    // Click into experience detail
    await coffeeCard.first().click();
    await page.waitForURL('**/experiences/*');

    await expect(page.locator('h1')).toContainText(/Coffee Ceremony/i);
    await expect(page.locator('text=850.00 ETB')).toBeVisible();

    // Select time slot
    const slotSelect = page.locator('select[name="slot_id"]');
    await expect(slotSelect).toBeVisible();
    await slotSelect.selectOption({ index: 1 });

    // Reactive price calculation check
    await expect(page.locator('text=Total Due')).toBeVisible();

    // Change participants to 2: 1700 ETB + 85 ETB + 267.75 VAT = 2052.75 ETB
    const participantInput = page.locator('input[name="participant_count"]');
    await participantInput.fill('2');
    await expect(page.locator('text=/2,?052\\.75/')).toBeVisible();

    await saveScreenshot(page, 'experience-detail-booking-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 2. Professional Services Marketplace & Specialist Directory
  |--------------------------------------------------------------------------
  */
  test('2. Professional Services Marketplace browses verified specialists and profiles', async ({ page }) => {
    await page.goto('/professionals');
    await expect(page).toHaveTitle(/Professional.*EthioProperty|EthioProperty/i);

    // Verify directory header and category filter
    await expect(page.locator('h1')).toContainText(/Professional Services Marketplace/i);

    // Filter by Property Inspector
    await page.selectOption('select[name="profession"]', 'property_inspector');
    await page.click('button:has-text("Filter")');
    await page.waitForLoadState('networkidle');

    // Verify Dawit Tesfaye inspector profile card and Verified badge
    const inspectorName = page.locator('text=Eng. Dawit Tesfaye');
    await expect(inspectorName).toBeVisible();
    await expect(page.locator('.bg-emerald-100:has-text("Verified")').first()).toBeVisible();

    await saveScreenshot(page, 'professionals-directory-desktop-1440');

    // Click to view profile
    await inspectorName.first().click();
    await page.waitForURL('**/professionals/*');

    await expect(page.locator('h1')).toContainText(/Eng. Dawit Tesfaye/i);
    await expect(page.locator('text=Starting Rate')).toBeVisible();
    await expect(page.locator('text=Submit Service Request')).toBeVisible();

    await saveScreenshot(page, 'professional-profile-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 3. Structured Property Inspection Certificate & Cryptographic Seal
  |--------------------------------------------------------------------------
  */
  test('3. Structured Property Inspection Certificate verifies 4-part weighted formula and vault seal', async ({ page }) => {
    // Authenticate as client/admin
    await page.goto('/dev-login/1?redirect=/services/inspections/INSP-2026-PASS88');
    await page.waitForLoadState('networkidle');

    await expect(page).toHaveTitle(/Property Inspection.*EthioProperty|EthioProperty/i);

    // Certificate title and reference
    await expect(page.locator('h1')).toContainText(/OFFICIAL PROPERTY INSPECTION CERTIFICATE/i);
    await expect(page.locator('text=INSP-2026-PASS88').first()).toBeVisible();

    // Verify Composite Score: 88.8 / 100
    await expect(page.locator('text=88.8')).toBeVisible();

    // Verify Verdict: PASS (case-insensitive badge)
    await expect(page.locator('.uppercase.tracking-wide:has-text("pass")')).toBeVisible();

    // Verify VL4 Inspected badge
    await expect(page.locator('text=VL4 Inspected')).toBeVisible();

    // Verify 4 weighted subsystems
    await expect(page.locator('text=Structural').first()).toBeVisible();
    await expect(page.locator('text=35%').first()).toBeVisible();
    await expect(page.locator('text=Electrical').first()).toBeVisible();
    await expect(page.locator('text=25%').first()).toBeVisible();
    await expect(page.locator('text=Plumbing').first()).toBeVisible();
    await expect(page.locator('text=20%').first()).toBeVisible();
    await expect(page.locator('text=Roof').first()).toBeVisible();

    // Verify Cryptographic Attestation & Tamper-Evident Seal
    await expect(page.locator('text=Cryptographic Attestation & Tamper-Evident Seal')).toBeVisible();
    await expect(page.locator('text=SHA-256 HMAC')).toBeVisible();
    await expect(page.locator('text=Module 05 Document Vault Archival')).toBeVisible();
    await expect(page.locator('text=Download Vault Certificate (5-Min Signed Link)')).toBeVisible();

    await saveScreenshot(page, 'inspection-certificate-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 4. Sovereign Government Integration Gateway Administration
  |--------------------------------------------------------------------------
  */
  test('4. Government Gateway Admin enforces default-disabled state, SSRF protection and query fallback', async ({ page }) => {
    // Log in as Super Admin via dev-login
    await page.goto('/dev-login/1?redirect=/admin/settings/government-gateway');
    await page.waitForLoadState('networkidle');

    await expect(page.locator('h1')).toContainText(/Government Integration Gateway/i);

    // Verify default-disabled policy callout
    await expect(page.locator('text=Default-Disabled Strict Policy')).toBeVisible();

    // Verify all 5 official connectors exist
    await expect(page.locator('text=fayda_national_id').first()).toBeVisible();
    await expect(page.locator('text=municipal_land_cadastre').first()).toBeVisible();
    await expect(page.locator('text=mor_tin_registry').first()).toBeVisible();
    await expect(page.locator('text=motri_business_license').first()).toBeVisible();
    await expect(page.locator('text=municipal_building_permit').first()).toBeVisible();

    // Verify active connectors count is 0
    await expect(page.locator('text=0 / 5')).toBeVisible();

    // Verify SSRF & IP Whitelist Active card
    await expect(page.locator('text=SSRF & IP Whitelist Active')).toBeVisible();

    await saveScreenshot(page, 'government-gateway-admin-desktop-1440');

    // Execute test query runner in simulation mode
    await page.selectOption('select[name="connector_identifier"]', 'fayda_national_id');
    await page.fill('input[name="reference"]', 'ET-FIN-TEST-001');
    await page.click('button:has-text("Execute Gateway Query")');
    await page.waitForLoadState('networkidle');

    // Confirm execution status banner
    await expect(page.locator('text=Verification Request Executed')).toBeVisible();
  });

  /*
  |--------------------------------------------------------------------------
  | 5. White-Label Multi-Tenancy & Developer Portals
  |--------------------------------------------------------------------------
  */
  test('5. White-Label Portals dynamically theme brand colors, modules and property core inventory', async ({ page }) => {
    // Sunshine Portal
    await page.goto('/portal/sunshine');
    await expect(page.locator('h1')).toContainText(/Sunshine Real Estate/i);
    await expect(page.locator('text=ሰንሻይን ሪል እስቴት')).toBeVisible();
    await expect(page.locator('text=Verified Portal')).toBeVisible();

    // Verify enabled modules navigation (BUY, RENT, Developments) using data-testid="tenant-nav"
    const tenantNav = page.locator('[data-testid="tenant-nav"]');
    await expect(tenantNav).toBeVisible();
    await expect(tenantNav).toContainText(/Buy/i);
    await expect(tenantNav).toContainText(/Rent/i);
    await expect(tenantNav).toContainText(/Developments/i);

    // Verify Single Property Core inventory
    await expect(page.locator('text=Sunshine Meri Luke Executive Villa')).toBeVisible();
    await expect(page.locator('text=Powered by ERE Single Property Core')).toBeVisible();

    await saveScreenshot(page, 'white-label-portal-sunshine-desktop-1440');

    // Admin White-Label Management
    await page.goto('/dev-login/1?redirect=/admin/settings/white-label');
    await page.waitForLoadState('networkidle');

    await expect(page.locator('h1')).toContainText(/White-Label Developer Portals/i);
    await expect(page.locator('text=Sunshine Real Estate')).toBeVisible();
    await expect(page.locator('text=Flintstones Real Estate')).toBeVisible();

    await saveScreenshot(page, 'white-label-admin-desktop-1440');
  });

  /*
  |--------------------------------------------------------------------------
  | 6. Production Observability, DR Runbook & Statutory Data Retention
  |--------------------------------------------------------------------------
  */
  test('6. Operations Dashboard verifies live health, DR runbook and never-purge immutability', async ({ page }) => {
    await page.goto('/dev-login/1?redirect=/admin/settings/operations');
    await page.waitForLoadState('networkidle');

    await expect(page.locator('h1')).toContainText(/Operations.*Disaster Recovery/i);

    // Verify live subsystem health indicators
    await expect(page.locator('text=Subsystem Health Checks')).toBeVisible();
    await expect(page.locator('text=/PostgreSQL \\/ PostGIS/')).toBeVisible();
    await expect(page.locator('text=Redis 7')).toBeVisible();
    await expect(page.locator('text=Horizon Queues')).toBeVisible();
    await expect(page.locator('text=Private Vault')).toBeVisible();
    await expect(page.locator('text=Gov Connectors')).toBeVisible();

    // Verify Disaster Recovery parameters (RPO: 15 Minutes, RTO: 60 Minutes)
    await expect(page.locator('[data-testid="stat-rpo"]')).toContainText('15 Minutes');
    await expect(page.locator('[data-testid="stat-rto"]')).toContainText('60 Minutes');

    // Run Isolated Restore Verification
    await page.locator('[data-testid="btn-verify-restore"]').click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('text=Disaster Recovery Isolated Restore Verification Succeeded')).toBeVisible();
    await expect(page.locator('[data-testid="stat-restore-status"]')).toContainText('VERIFIED');

    // Verify Statutory Data Retention Policies
    await expect(page.locator('text=Statutory Data Retention Policies').first()).toBeVisible();

    // Verify NEVER PURGE (IMMUTABLE) protection on Financial Ledger
    const ledgerRow = page.locator('[data-testid="retention-row-financial_ledger"]');
    await expect(ledgerRow).toBeVisible();
    await expect(ledgerRow.locator('[data-testid="badge-never-purge"]')).toContainText('NEVER PURGE (IMMUTABLE)');
    await expect(ledgerRow.locator('button:has-text("Purge Expired")')).toHaveCount(0); // Cannot be purged

    await saveScreenshot(page, 'operations-observability-desktop-1440');

    // Mobile viewport
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.locator('[data-testid="stat-rpo"]')).toBeVisible();
    await saveScreenshot(page, 'operations-mobile-390');

    // Reset viewport
    await page.setViewportSize({ width: 1280, height: 800 });
  });

  /*
  |--------------------------------------------------------------------------
  | 7. Safe Public Health Endpoint (/api/health)
  |--------------------------------------------------------------------------
  */
  test('7. Safe Public Health Endpoint returns operational status without leaking credentials', async ({ request }) => {
    const res = await request.get('/api/health');
    expect(res.status()).toBe(200);

    const body = await res.json();
    expect(body.status).toBe('healthy');
    expect(body.message).toBe('ERE platform operational');
    expect(body.timestamp).toBeDefined();

    // Verify no secret or internal configuration exposure
    expect(body.db_password).toBeUndefined();
    expect(body.database_url).toBeUndefined();
    expect(body.redis_password).toBeUndefined();
    expect(body.aws_secret).toBeUndefined();
    expect(body.stack_trace).toBeUndefined();
  });
});
