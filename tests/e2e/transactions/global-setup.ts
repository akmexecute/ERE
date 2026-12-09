import { request } from '@playwright/test';

async function globalSetup(): Promise<void> {
  const baseURL = process.env.E2E_TX_BASE_URL || 'http://127.0.0.1:8018';
  const requestContext = await request.newContext({ baseURL });

  try {
    const res = await requestContext.get('/api/e2e/db-check');
    if (!res.ok()) {
      throw new Error(`[TX E2E SAFETY] /api/e2e/db-check returned HTTP ${res.status()}`);
    }

    const data = await res.json();
    if (!data.is_e2e_isolated) {
      throw new Error(
        `CRITICAL DATABASE SAFETY VIOLATION: Playwright TX runner hit [${data.database}], NOT storage/framework/testing/ere-e2e.sqlite.`
      );
    }

    console.log(`[TX E2E SAFETY] Isolated database confirmed: ${data.database}`);
  } finally {
    await requestContext.dispose();
  }
}

export default globalSetup;
