import { expect, Page } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as crypto from 'crypto';
import * as fs from 'fs';
import * as path from 'path';
import * as zlib from 'zlib';

export const TX_SCREENSHOT_DIR = 'docs/reports/qa/transactions/screenshots';
export const TX_FIXTURE_DIR = 'storage/framework/testing/tx-fixtures';
export const E2E_SQLITE_PATH = 'storage/framework/testing/ere-e2e.sqlite';

export const STAFF_ACTORS = {
  moderator: '+251911880077',
  officer: '+251911880066',
  finance: '+251911880099',
  admin: '+251911234567',
};

function crc32(buf: Buffer): Buffer {
  let crc = 0xffffffff;
  for (let i = 0; i < buf.length; i++) {
    crc ^= buf[i];
    for (let j = 0; j < 8; j++) {
      crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
    }
  }
  const out = Buffer.alloc(4);
  out.writeUInt32BE((crc ^ 0xffffffff) >>> 0, 0);
  return out;
}

function makeChunk(type: string, data: Buffer): Buffer {
  const len = Buffer.alloc(4);
  len.writeUInt32BE(data.length, 0);
  const typeBuf = Buffer.from(type, 'ascii');
  const crc = crc32(Buffer.concat([typeBuf, data]));
  return Buffer.concat([len, typeBuf, data, crc]);
}

export function ensureTestFixtures(): {
  photo1: string;
  photo2: string;
  deed: string;
  idFront: string;
  idBack: string;
} {
  if (!fs.existsSync(TX_FIXTURE_DIR)) {
    fs.mkdirSync(TX_FIXTURE_DIR, { recursive: true });
  }

  const writeSolidPng = (filename: string, r: number, g: number, b: number): string => {
    const filePath = path.join(TX_FIXTURE_DIR, filename);
    if (fs.existsSync(filePath)) {
      return path.resolve(filePath);
    }

    const width = 32;
    const height = 32;
    const sig = Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);

    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8; // bit depth
    ihdr[9] = 2; // RGB
    ihdr[10] = 0;
    ihdr[11] = 0;
    ihdr[12] = 0;

    const rawRows: Buffer[] = [];
    for (let y = 0; y < height; y++) {
      const row = Buffer.alloc(1 + width * 3);
      row[0] = 0; // filter none
      for (let x = 0; x < width; x++) {
        row[1 + x * 3] = r;
        row[1 + x * 3 + 1] = g;
        row[1 + x * 3 + 2] = b;
      }
      rawRows.push(row);
    }

    const compressed = zlib.deflateSync(Buffer.concat(rawRows));
    const png = Buffer.concat([
      sig,
      makeChunk('IHDR', ihdr),
      makeChunk('IDAT', compressed),
      makeChunk('IEND', Buffer.alloc(0)),
    ]);

    fs.writeFileSync(filePath, png);
    return path.resolve(filePath);
  };

  return {
    photo1: writeSolidPng('property-photo-1.png', 49, 92, 80),
    photo2: writeSolidPng('property-photo-2.png', 220, 232, 226),
    deed: writeSolidPng('ownership-deed.png', 29, 29, 31),
    idFront: writeSolidPng('national-id-front.png', 65, 105, 225),
    idBack: writeSolidPng('national-id-back.png', 110, 110, 115),
  };
}

export async function saveTxScreenshot(page: Page, name: string): Promise<void> {
  if (!fs.existsSync(TX_SCREENSHOT_DIR)) {
    fs.mkdirSync(TX_SCREENSHOT_DIR, { recursive: true });
  }
  await page.waitForTimeout(250);
  await page.screenshot({ path: path.join(TX_SCREENSHOT_DIR, `${name}.png`), fullPage: false });
}

export function queryE2eDb<T = Record<string, any>>(sql: string, params: unknown[] = []): T[] {
  const payload = Buffer.from(JSON.stringify({ sql, params }), 'utf8').toString('base64');
  const script = `
    $in = json_decode(base64_decode('${payload}'), true);
    $db = new PDO('sqlite:${E2E_SQLITE_PATH}');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $db->prepare($in['sql']);
    $stmt->execute($in['params']);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  `;
  const raw = execFileSync('php', ['-r', script], { encoding: 'utf8' });
  return JSON.parse(raw) as T[];
}

export function queryOneE2eDb<T = Record<string, any>>(sql: string, params: unknown[] = []): T | null {
  const rows = queryE2eDb<T>(sql, params);
  return rows.length > 0 ? rows[0] : null;
}

export async function switchActorOtpViaUi(
  page: Page,
  opts: { phone: string; name?: string; role?: 'buyer' | 'property_owner' | 'agent' }
): Promise<void> {
  await page.context().clearCookies();
  await page.goto('/login', { waitUntil: 'domcontentloaded' });

  if (opts.role === 'property_owner') {
    await page.locator('button:has-text("List Property")').click();
  } else if (opts.role === 'agent') {
    await page.locator('button:has-text("Agent / Firm")').click();
  } else if (opts.role === 'buyer') {
    await page.locator('button:has-text("Buy / Rent")').click();
  }

  if (opts.name) {
    await page.locator('#name_input').fill(opts.name);
  }
  await page.locator('#phone').fill(opts.phone);

  await page.locator('button:has-text("Send 6-Digit Verification Code")').click();

  const autoFillBtn = page.locator('button:has-text("Auto-fill")');
  await expect(autoFillBtn).toBeVisible({ timeout: 15000 });
  await autoFillBtn.click();

  await page.locator('form[action$="/auth/otp/verify"] button[type="submit"]').click();
  await page.waitForLoadState('domcontentloaded');
  await expect(page).not.toHaveURL(/\/login$/);
}

export async function apiCsrfHeaders(page: Page): Promise<Record<string, string>> {
  let token = await page
    .evaluate(() => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
    .catch(() => '');
  if (!token) {
    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    token = await page.evaluate(
      () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    );
  }
  return {
    Accept: 'application/json',
    'X-CSRF-TOKEN': token,
  };
}

export async function switchActorOtpApi(page: Page, phone: string, name?: string, role?: string): Promise<void> {
  await page.context().clearCookies();
  const sendRes = await page.request.post('/auth/otp/send', {
    headers: { Accept: 'application/json' },
    data: { phone, purpose: 'login' },
  });
  expect(sendRes.ok()).toBeTruthy();
  const sendData = await sendRes.json();
  const code = sendData.debug_code || '187680';

  const verifyRes = await page.request.post('/auth/otp/verify', {
    headers: { Accept: 'application/json' },
    data: { phone, code, purpose: 'login', name, role },
  });
  expect(verifyRes.ok()).toBeTruthy();
}

export async function completeNationalIdVerificationViaUi(
  page: Page,
  opts: { nationalIdNumber: string; nationalIdType?: 'fayda' | 'national_id' | 'kebele_id' | 'passport' }
): Promise<void> {
  const fixtures = ensureTestFixtures();
  await page.goto('/identity/verify', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('h1')).toContainText('Identity Verification');

  if (opts.nationalIdType) {
    await page.locator('select[name="national_id_type"]').selectOption(opts.nationalIdType);
  }
  await page.locator('input[name="national_id_number"]').fill(opts.nationalIdNumber);
  await page.locator('#id_front_image_input').setInputFiles(fixtures.idFront);
  await page.locator('#id_back_image_input').setInputFiles(fixtures.idBack);

  await page.locator('button:has-text("Submit Identification Documents")').click();
  await page.waitForLoadState('domcontentloaded');

  const statusRes = await page.request.get('/identity/status?action=make_offer');
  expect(statusRes.ok()).toBeTruthy();
  const statusJson = await statusRes.json();
  expect(statusJson.data.allowed).toBeTruthy();
}

export async function approveListingAsModeratorViaUi(
  page: Page,
  listingCode: string,
  options: { bypassQuota?: boolean; overrideReason?: string } = {}
): Promise<void> {
  await switchActorOtpViaUi(page, { phone: STAFF_ACTORS.moderator });
  await page.goto('/admin/moderation?status=pending_review', { waitUntil: 'domcontentloaded' });
  const row = page.locator(`tr:has-text("${listingCode}")`).first();
  await expect(row).toBeVisible({ timeout: 15000 });
  await row.locator('a:has-text("Inspect")').click();
  await page.waitForLoadState('domcontentloaded');

  const verifyCheckbox = page.locator('input[name="verify_property_ownership"]');
  if (await verifyCheckbox.isVisible()) {
    await verifyCheckbox.check();
  }

  if (options.bypassQuota) {
    const bypassBox = page.locator('input[name="bypass_quota"]');
    if (await bypassBox.isVisible()) {
      await bypassBox.check();
      await page.locator('textarea[name="override_reason"]').fill(
        options.overrideReason || 'E2E compliance simulation override approved.'
      );
    }
  }

  await page.locator('button:has-text("Approve Listing")').click();
  await page.waitForLoadState('domcontentloaded');
  await expect(page.locator('body')).toContainText(/published/i);
}

export async function checkoutAndSettleViaSandboxWebhook(
  page: Page,
  checkoutUrl: string,
  opts: {
    method?: 'telebirr' | 'cbe_birr';
    customAmount?: string;
    screenshotPrefix?: string;
  } = {}
): Promise<{ referenceCode: string; paymentUuid: string; totalAmount: number }> {
  const method = opts.method || 'telebirr';
  await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('h1')).toContainText('Secure Unified Checkout');

  if (opts.customAmount) {
    const customInput = page.locator('input#customAmount');
    await expect(customInput).toBeVisible();
    await customInput.fill(opts.customAmount);
  }

  await page.locator(`label:has(input[value="${method}"])`).click();
  if (opts.screenshotPrefix) {
    await saveTxScreenshot(page, `${opts.screenshotPrefix}-checkout`);
  }

  await page.getByRole('button', { name: /Proceed with Payment/i }).click();
  await page.waitForURL(/\/payments\/[0-9a-f-]+/i);

  const urlMatch = page.url().match(/\/payments\/([^/?#]+)/i);
  const paymentUuid = urlMatch ? urlMatch[1] : '';
  expect(paymentUuid).not.toBe('');

  const paymentRow = queryOneE2eDb<{ reference_code: string; total_amount_etb: number; status: string }>(
    'SELECT reference_code, total_amount_etb, status FROM payments WHERE uuid = ? OR reference_code = ?',
    [paymentUuid, paymentUuid]
  );
  expect(paymentRow).not.toBeNull();
  const referenceCode = paymentRow!.reference_code;
  const totalAmount = Number(paymentRow!.total_amount_etb);

  if (method === 'telebirr') {
    const rawBody = JSON.stringify({
      outTradeNo: referenceCode,
      tradeNo: `TB-SIM-${Date.now()}`,
      msisdn: `evt_${referenceCode}_${Date.now()}`,
      tradeStatus: 'COMPLETED',
      totalAmount,
    });
    const secret = 'telebirr_mock_signing_key_secret_2026';
    const signature = crypto.createHmac('sha256', secret).update(rawBody).digest('hex');

    const hookRes = await page.request.post('/api/webhooks/payments/telebirr', {
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'x-signature': signature,
      },
      data: rawBody,
    });
    if (!hookRes.ok()) {
      throw new Error(`Telebirr sandbox webhook failed (${hookRes.status()}): ${await hookRes.text()}`);
    }
    const hookJson = await hookRes.json();
    expect(hookJson.received).toBe(true);
    expect(hookJson.result.status).toBe('success');
  } else {
    throw new Error(`Add secret config if settling non-telebirr method in test helper: ${method}`);
  }

  await page.reload({ waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText(/successful/i);
  if (opts.screenshotPrefix) {
    await saveTxScreenshot(page, `${opts.screenshotPrefix}-payment-confirmed`);
  }

  return { referenceCode, paymentUuid, totalAmount };
}

export interface WizardListingInput {
  wizardType: 'sale' | 'land' | 'rent' | 'lease' | 'stay';
  categoryCode: 'RES' | 'LND' | 'COM';
  propertyTypeCode: string;
  titleEn: string;
  titleAm?: string;
  descriptionEn: string;
  areaBasis?: 'building_area' | 'land_area';
  landAreaSqm?: string;
  buildingAreaSqm?: string;
  bedrooms?: string;
  bathrooms?: string;
  floors?: string;
  parkingSpaces?: string;
  priceEtb: string;
  pricePeriod?: 'total' | 'per_month' | 'per_year' | 'per_night';
  amenities?: string[];
  features?: Record<string, string>;
  screenshotPrefix?: string;
}

export async function createListingViaWizardUi(
  page: Page,
  input: WizardListingInput
): Promise<{
  listingId: number;
  listingCode: string;
  slug: string;
  propertyId: number;
  propertyCode: string;
}> {
  const fixtures = ensureTestFixtures();
  await page.goto(`/listings/wizard?type=${input.wizardType}`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('h1')).toContainText('Post a Property & Create Listing');

  // Step 1: Category, type, narrative
  await page.locator('select[name="category_code"]').selectOption(input.categoryCode);
  await page.locator('select[name="property_type_code"]').selectOption(input.propertyTypeCode);
  if (input.areaBasis) {
    await page.locator('select[name="area_basis"]').selectOption(input.areaBasis);
  }
  await page.locator('input[name="title_en"]').fill(input.titleEn);
  if (input.titleAm) {
    await page.locator('input[name="title_am"]').fill(input.titleAm);
  }
  await page.locator('textarea[name="description_en"]').fill(input.descriptionEn);
  await page.locator('button:has-text("Next Step")').click();

  // Step 2: Location cascade
  const regionSelect = page.locator('select[name="region_id"]');
  await expect(regionSelect.locator('option')).not.toHaveCount(1, { timeout: 15000 });
  const regionOptionValue = await regionSelect.locator('option').nth(1).getAttribute('value');
  expect(regionOptionValue).toBeTruthy();
  await regionSelect.selectOption(regionOptionValue!);

  const citySelect = page.locator('select[name="city_id"]');
  await expect(citySelect).toBeEnabled({ timeout: 15000 });
  await expect(citySelect.locator('option')).not.toHaveCount(1, { timeout: 15000 });
  const cityOptionValue = await citySelect.locator('option').nth(1).getAttribute('value');
  await citySelect.selectOption(cityOptionValue!);

  const subcitySelect = page.locator('select[name="subcity_id"]');
  await subcitySelect.waitFor({ state: 'visible', timeout: 15000 }).catch(() => {});
  if (await subcitySelect.isVisible()) {
    const subcityOptionValue = await subcitySelect.locator('option').nth(1).getAttribute('value');
    if (subcityOptionValue) {
      await subcitySelect.selectOption(subcityOptionValue);
    }
  }
  await page.locator('button:has-text("Next Step")').click();

  // Step 3: Dimensions, features & amenities
  if (input.landAreaSqm) {
    await page.locator('input[name="land_area_sqm"]').fill(input.landAreaSqm);
  }
  if (input.buildingAreaSqm && input.categoryCode !== 'LND') {
    await page.locator('input[name="building_area_sqm"]').fill(input.buildingAreaSqm);
  }
  if (input.bedrooms && (input.categoryCode === 'RES')) {
    await page.locator('input[name="bedrooms"]').fill(input.bedrooms);
  }
  if (input.bathrooms && input.categoryCode !== 'LND') {
    await page.locator('input[name="bathrooms"]').fill(input.bathrooms);
  }
  if (input.floors && input.categoryCode !== 'LND') {
    await page.locator('input[name="floors"]').fill(input.floors);
  }
  if (input.parkingSpaces) {
    await page.locator('input[name="parking_spaces"]').fill(input.parkingSpaces);
  }
  if (input.features) {
    for (const [slug, val] of Object.entries(input.features)) {
      const field = page.locator(`[name="features[${slug}]"]`).first();
      if (await field.isVisible()) {
        const tag = await field.evaluate((el) => el.tagName.toLowerCase());
        if (tag === 'select') {
          await field.selectOption(val);
        } else {
          await field.fill(val);
        }
      }
    }
  }
  for (const amenitySlug of input.amenities ?? ['wifi', 'backup-generator', 'water-tank']) {
    const chk = page.locator(`input[name="amenities[]"][value="${amenitySlug}"]`);
    if (await chk.isVisible()) {
      await chk.check();
    }
  }
  await page.locator('button:has-text("Next Step")').click();

  // Step 4: Photos & Supporting Ownership/Contract Docs
  await page.locator('input[name="photos[]"]').setInputFiles([fixtures.photo1, fixtures.photo2]);
  await page.locator('input[name="documents[]"]').setInputFiles([fixtures.deed]);
  await page.locator('button:has-text("Next Step")').click();

  // Step 5: Price & Submit
  await page.locator('input[name="price_etb"]').fill(input.priceEtb);
  if (input.pricePeriod) {
    await page.locator('select[name="price_period"]').selectOption(input.pricePeriod);
  }
  if (input.screenshotPrefix) {
    await saveTxScreenshot(page, `${input.screenshotPrefix}-wizard-step5`);
  }

  await page.locator('button:has-text("Submit Listing for Moderation")').click();
  await page.waitForURL(/\/dashboard/, { timeout: 30000 });
  await expect(page.locator('body')).toContainText('submitted for moderation review');

  const row = queryOneE2eDb<{
    listing_id: number;
    listing_code: string;
    slug: string;
    property_id: number;
    property_code: string;
    status: string;
  }>(
    `SELECT l.id AS listing_id, l.listing_code, l.slug, p.id AS property_id, p.property_code, l.status
     FROM listings l
     JOIN properties p ON p.id = l.property_id
     WHERE p.title_en = ?
     ORDER BY l.id DESC
     LIMIT 1`,
    [input.titleEn]
  );
  expect(row).not.toBeNull();
  expect(row!.status).toBe('pending_review');

  return {
    listingId: Number(row!.listing_id),
    listingCode: row!.listing_code,
    slug: row!.slug,
    propertyId: Number(row!.property_id),
    propertyCode: row!.property_code,
  };
}

