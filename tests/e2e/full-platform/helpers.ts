import { expect, Page } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

export const VIEWPORTS = {
  desktop: { width: 1440, height: 900 },
  tablet: { width: 768, height: 1024 },
  mobile: { width: 390, height: 844 },
};

export const COMMON_PASSWORD = 'EreTestPass2026!#';

export const ACTORS = {
  buyer: {
    email: 'buyer.e2e@ethioproperty.et',
    phone: '+251911445566',
    name: 'Dawit Kebede (Buyer)',
  },
  seller: {
    email: 'seller.e2e@ethioproperty.et',
    phone: '+251911778899',
    name: 'Almaz Ayele (Seller)',
  },
  tenant: {
    email: 'tenant.e2e@ethioproperty.et',
    phone: '+251912334455',
    name: 'Hiwot Mengistu (Tenant)',
  },
  agent: {
    email: 'agent.e2e@ethioproperty.et',
    phone: '+251911880011',
    name: 'Tewodros Kassahun (Agent)',
  },
  manager: {
    email: 'manager.e2e@ethioproperty.et',
    phone: '+251911880022',
    name: 'Bethlehem Haile (Agency Manager)',
  },
  host: {
    email: 'host.e2e@ethioproperty.et',
    phone: '+251911990011',
    name: 'Alemayehu Tadesse (Host)',
  },
  guest: {
    email: 'guest.e2e@ethioproperty.et',
    phone: '+251944556677',
    name: 'Solomon Berhanu (Guest)',
  },
  developer: {
    email: 'developer.e2e@ethioproperty.et',
    phone: '+251911880033',
    name: 'Bole Horizon Developer',
  },
  investor: {
    email: 'investor.e2e@ethioproperty.et',
    phone: '+251911880044',
    name: 'Dawit Girma (Investor)',
  },
  propmanager: {
    email: 'propmanager.e2e@ethioproperty.et',
    phone: '+251911880055',
    name: 'Meron Assefa (Property Manager)',
  },
  officer: {
    email: 'officer.e2e@ethioproperty.et',
    phone: '+251911880066',
    name: 'Henok Verification Officer',
  },
  moderator: {
    email: 'moderator.e2e@ethioproperty.et',
    phone: '+251911880077',
    name: 'Sara Listing Moderator',
  },
  support: {
    email: 'support.e2e@ethioproperty.et',
    phone: '+251911880088',
    name: 'Kidus Customer Support',
  },
  finance: {
    email: 'finance.e2e@ethioproperty.et',
    phone: '+251911880099',
    name: 'Tigist Finance Officer',
  },
  admin: {
    email: 'admin@ethioproperty.et',
    phone: '+251911234567',
    name: 'Abebe Bikila (Super Admin)',
  },
};

const QA_SCREENSHOTS_DIR = 'docs/reports/qa/full-platform/screenshots';
const BRAIN_SCREENSHOTS_DIR = 'C:/Users/Akrem Mohmmed/.gemini/antigravity/brain/0b8d4916-b592-4285-922a-f9c27a17731d/screenshots/full-platform';

export function ensureScreenshotDirs(): void {
  if (!fs.existsSync(QA_SCREENSHOTS_DIR)) {
    fs.mkdirSync(QA_SCREENSHOTS_DIR, { recursive: true });
  }
  try {
    if (!fs.existsSync(BRAIN_SCREENSHOTS_DIR)) {
      fs.mkdirSync(BRAIN_SCREENSHOTS_DIR, { recursive: true });
    }
  } catch (e) {
    // ignore
  }
}

export async function saveScreenshot(page: Page, name: string): Promise<void> {
  ensureScreenshotDirs();
  await page.waitForTimeout(350);
  const p1 = `${QA_SCREENSHOTS_DIR}/${name}.png`;
  await page.screenshot({ path: p1, fullPage: false });

  try {
    const p2 = `${BRAIN_SCREENSHOTS_DIR}/${name}.png`;
    await page.screenshot({ path: p2, fullPage: false });
  } catch (e) {
    // ignore
  }
}

export async function loginWithOtp(page: Page, phone: string): Promise<void> {
  const sendRes = await page.request.post('/auth/otp/send', {
    headers: { 'Accept': 'application/json' },
    data: { phone, purpose: 'login' },
  });
  expect(sendRes.ok()).toBeTruthy();
  const sendData = await sendRes.json();
  const code = sendData.debug_code || '187680';

  const verifyRes = await page.request.post('/auth/otp/verify', {
    headers: { 'Accept': 'application/json' },
    data: { phone, code, purpose: 'login' },
  });
  expect(verifyRes.ok()).toBeTruthy();
}

export async function loginWithPassword(page: Page, email: string, password = COMMON_PASSWORD): Promise<void> {
  await page.goto('/login', { waitUntil: 'domcontentloaded' });
  
  // If in OTP mode on UI, switch to Password mode if button available
  const pwdModeBtn = page.locator('button:has-text("Password"), a:has-text("Password"), button:has-text("Sign in with email")').first();
  if (await pwdModeBtn.isVisible().catch(() => false)) {
    await pwdModeBtn.click();
    await page.waitForTimeout(200);
  }

  const emailInput = page.locator('input[type="email"], input[name="email"], input[id="email"]').first();
  if (await emailInput.isVisible().catch(() => false)) {
    await emailInput.fill(email);
    const pwdInput = page.locator('input[type="password"], input[name="password"]').first();
    await pwdInput.fill(password);
    const submitBtn = page.locator('button[type="submit"]').first();
    await submitBtn.click();
    await page.waitForLoadState('domcontentloaded');
  } else {
    // Fallback: use phone OTP authentication for robustness across UI modes
    const actorKey = Object.keys(ACTORS).find(k => (ACTORS as any)[k].email === email);
    const phone = actorKey ? (ACTORS as any)[actorKey].phone : '+251911234567';
    await loginWithOtp(page, phone);
  }
}

export async function loginAsActor(page: Page, actorKey: keyof typeof ACTORS): Promise<void> {
  const actor = ACTORS[actorKey];
  if (!actor) {
    throw new Error(`Unknown actor: ${actorKey}`);
  }
  await loginWithOtp(page, actor.phone);
}
