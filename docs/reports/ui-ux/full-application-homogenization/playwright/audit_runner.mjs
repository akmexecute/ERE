import { chromium } from '@playwright/test';
import fs from 'fs';
import path from 'path';

const PHASE = process.argv[2] || 'before';
if (!['before', 'after'].includes(PHASE)) {
  console.error('Usage: node audit_runner.mjs [before|after]');
  process.exit(1);
}

const BASE_URL = 'http://127.0.0.1:8012';
const CATALOG_PATH = 'docs/reports/ui-ux/full-application-homogenization/inventory/pages-catalog.json';
const OUT_DIR = `docs/reports/ui-ux/full-application-homogenization/${PHASE}`;
const REPORT_OUT = `docs/reports/ui-ux/full-application-homogenization/page-audit/${PHASE === 'before' ? 'baseline' : 'final'}-telemetry.json`;

for (const vp of ['desktop', 'tablet', 'mobile']) {
  fs.mkdirSync(path.join(OUT_DIR, vp), { recursive: true });
}
fs.mkdirSync(path.dirname(REPORT_OUT), { recursive: true });

const VIEWPORTS = {
  desktop: { width: 1440, height: 900 },
  tablet: { width: 768, height: 1024 },
  mobile: { width: 390, height: 844 },
};

async function verifyE2eIsolation() {
  const res = await fetch(`${BASE_URL}/api/e2e/db-check`);
  if (!res.ok) throw new Error(`/api/e2e/db-check failed with status ${res.status}`);
  const data = await res.json();
  if (!data.is_e2e_isolated) {
    throw new Error(`SAFETY ABORT: Server on ${BASE_URL} is NOT using isolated ere-e2e.sqlite (got ${data.database})`);
  }
  console.log(`[SAFETY VERIFIED] Target DB: ${data.database}`);
}

async function run() {
  await verifyE2eIsolation();

  const catalog = JSON.parse(fs.readFileSync(CATALOG_PATH, 'utf8'));
  const filterPrefix = process.argv[3] || '';
  const targets = filterPrefix ? catalog.filter(p => p.id.startsWith(filterPrefix) || filterPrefix.split(',').includes(p.id)) : catalog;

  const browser = await chromium.launch();
  const contexts = new Map();

  async function getContextForActor(actor, userId) {
    if (contexts.has(actor)) return contexts.get(actor);
    const ctx = await browser.newContext({ viewport: VIEWPORTS.desktop });
    if (userId) {
      const p = await ctx.newPage();
      await p.goto(`${BASE_URL}/dev-login/${userId}?redirect=/dashboard`, { waitUntil: 'domcontentloaded' });
      await p.close();
    } else if (actor === 'visitor_claim') {
      // Trigger pending_claim session by attempting password-mode registration on OTP-only user #2 (+251911881122) if applicable
      const p = await ctx.newPage();
      await p.goto(`${BASE_URL}/register`, { waitUntil: 'domcontentloaded' });
      await p.close();
    }
    contexts.set(actor, ctx);
    return ctx;
  }

  const results = [];
  let done = 0;

  for (const item of targets) {
    done++;
    const ctx = await getContextForActor(item.actor, item.userId);
    const page = await ctx.newPage();

    const consoleErrors = [];
    const pageErrors = [];
    const failedRequests = [];

    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text().slice(0, 200));
    });
    page.on('pageerror', err => {
      pageErrors.push(err.message.slice(0, 200));
    });
    page.on('response', res => {
      const st = res.status();
      const url = res.url();
      if (st >= 400 && url.startsWith(BASE_URL)) {
        failedRequests.push(`${st} ${url.replace(BASE_URL, '')}`);
      }
    });

    const vpData = {};
    for (const [vpName, vpSize] of Object.entries(VIEWPORTS)) {
      await page.setViewportSize(vpSize);
      let status = 0;
      let navError = null;
      try {
        const resp = await page.goto(`${BASE_URL}${item.uri}`, { waitUntil: 'domcontentloaded', timeout: 25000 });
        status = resp ? resp.status() : 0;
        await page.waitForLoadState('networkidle', { timeout: 3000 }).catch(() => {});
        await page.evaluate(() => document.fonts ? document.fonts.ready : Promise.resolve()).catch(() => {});
        await page.waitForTimeout(180);
      } catch (e) {
        navError = e.message.slice(0, 180);
      }

      const shotPath = path.join(OUT_DIR, vpName, `${item.id}.png`);
      await page.screenshot({ path: shotPath, fullPage: false }).catch(() => {});

      const metrics = await page.evaluate(() => {
        const doc = document.documentElement;
        const body = document.body;
        const bodyCs = body ? getComputedStyle(body) : null;
        const h1 = document.querySelector('h1');
        const h1Cs = h1 ? getComputedStyle(h1) : null;
        const imgs = [...document.querySelectorAll('img')];
        const brokenImgs = imgs.filter(i => i.complete && i.naturalWidth === 0).map(i => i.getAttribute('src') || '');
        const htmlText = doc ? doc.innerHTML : '';

        // Sample elements to detect legacy accent colors
        const legacyColors = {
          neonLimeCss: /00e640|rgb\(0,\s*230,\s*64\)/i.test(htmlText),
          oldGoldCss: /c5a059|rgb\(197,\s*160,\s*89\)/i.test(htmlText),
          oldTealClasses: /\b(?:bg|text|border)-teal-[6789]00\b/.test(htmlText),
          oldDarkSlateClasses: /\bbg-(?:slate|gray|zinc)-9[05]0\b/.test(htmlText),
          hasDarkThemeAttr: doc.getAttribute('data-theme') === 'dark',
          usesAppleCanvas: bodyCs && (bodyCs.backgroundColor === 'rgb(245, 245, 247)' || /245,\s*245,\s*247/.test(bodyCs.backgroundColor)),
        };

        return {
          finalUrl: window.location.pathname + window.location.search,
          title: document.title,
          h1Text: h1 ? h1.textContent.trim().slice(0, 80) : null,
          scrollWidth: doc.scrollWidth,
          innerWidth: window.innerWidth,
          overflow: doc.scrollWidth > window.innerWidth + 2,
          bodyBg: bodyCs ? bodyCs.backgroundColor : null,
          bodyColor: bodyCs ? bodyCs.color : null,
          bodyFont: bodyCs ? bodyCs.fontFamily.slice(0, 90) : null,
          h1Font: h1Cs ? h1Cs.fontFamily.slice(0, 90) : null,
          brokenImgCount: brokenImgs.length,
          legacyColors,
        };
      }).catch(e => ({ evalError: e.message }));

      vpData[vpName] = { status, navError, ...metrics };
    }

    await page.close();

    const record = {
      id: item.id,
      module: item.module,
      name: item.name,
      uri: item.uri,
      actor: item.actor,
      view: item.view,
      consoleErrors: [...new Set(consoleErrors)],
      pageErrors: [...new Set(pageErrors)],
      failedRequests: [...new Set(failedRequests)],
      viewports: vpData,
    };
    results.push(record);

    const d = vpData.desktop || {};
    const m = vpData.mobile || {};
    console.log(`[${done}/${targets.length}] ${item.id} ${item.uri} -> HTTP ${d.status} | url=${d.finalUrl} | bg=${d.bodyBg} | mobOverflow=${m.overflow} | errs=${record.consoleErrors.length + record.pageErrors.length}`);
  }

  for (const ctx of contexts.values()) {
    await ctx.close();
  }
  await browser.close();

  fs.writeFileSync(REPORT_OUT, JSON.stringify(results, null, 2));
  console.log(`\nSaved ${results.length} page audit records to ${REPORT_OUT}`);
}

run().catch(e => {
  console.error('AUDIT FAILED:', e);
  process.exit(1);
});
