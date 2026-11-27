import { request } from '@playwright/test';

async function globalSetup() {
  const requestContext = await request.newContext({
    baseURL: 'http://127.0.0.1:8000',
  });

  try {
    const res = await requestContext.get('/api/e2e/db-check');
    if (!res.ok()) {
      throw new Error(`[E2E SAFETY] /api/e2e/db-check responded with HTTP status ${res.status()}`);
    }

    const data = await res.json();
    if (!data.is_e2e_isolated) {
      throw new Error(
        `CRITICAL DATABASE SAFETY VIOLATION: Playwright is connected to [${data.database}], which is NOT an isolated E2E database (storage/framework/testing/ere-e2e.sqlite)! Aborting to prevent modifying development data.`
      );
    }

    console.log(`[E2E SAFETY] Verified database isolation: target DB is [${data.database}]`);
  } catch (err: any) {
    console.error(`[E2E SAFETY CHECK FAILED]: ${err.message}`);
    throw err;
  } finally {
    await requestContext.dispose();
  }
}

export default globalSetup;

