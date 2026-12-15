import { test, expect } from '@playwright/test';
import { OUTAGE_MONITOR, SEEDED_MONITORS, TENANT, openDashboard } from './helpers';

/**
 * REQ-DEMO-013 happy path against demo/symfony8 (data reset by `make test-e2e` → reset-demo):
 * dashboard boots with the seeded monitors, a monitor can be created and opened, the public status
 * page lists the services and the settings screens render.
 */
test.describe('Uptime Monitor demo', () => {
  test('dashboard lists the seeded monitors with live status and history', async ({ page }) => {
    await openDashboard(page);
    // Page header actions (the demo masthead has links with the same names).
    const content = page.locator('#nowo-ui-content');
    await expect(content.getByRole('link', { name: 'Settings' })).toBeVisible();
    await expect(content.getByRole('link', { name: 'Status page' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Recent checks' })).toBeVisible();
    await expect(page.getByRole('searchbox', { name: 'Search monitors' }).or(page.getByLabel('Search monitors'))).toBeVisible();
  });

  test('summary: Go to monitors is in the page header and in the services card (1.44.0, UM-8)', async ({ page }) => {
    await page.goto(`/uptime/${TENANT}/summary`);
    const card = page.locator('.uptime-status-services');
    const copy = card.getByTestId('uptime-summary-monitors-card');
    await expect(copy).toBeVisible();
    // Inside the card that holds the services list (the table region of this page), and the header keeps the original.
    expect(await copy.evaluate((el) => !!el.closest('.uptime-status-services')?.querySelector('.uptime-status-list'))).toBe(true);
    await expect(page.getByTestId('uptime-summary-monitors').first()).toBeVisible();
    await copy.click();
    await expect(page).toHaveURL(new RegExp(`/uptime/${TENANT}/?$`));
  });

  test('creates an HTTP monitor and opens its detail page', async ({ page }) => {
    const name = `E2E probe ${Date.now()}`;
    await page.goto(`/uptime/${TENANT}/monitors/new`);
    await expect(page.getByRole('heading', { name: 'New monitor' })).toBeVisible();
    await page.getByLabel('Monitor type').selectOption('http');
    await page.getByLabel('Friendly name').fill(name);
    await page.getByLabel('URL (HTTP/HTTPS)').fill('http://php/demo/uptime/ok');
    await page.getByRole('button', { name: 'Save' }).click();

    await expect(page).toHaveURL(new RegExp(`/uptime/${TENANT}/?$`));
    await expect(page.getByText(`Monitor "${name}" created.`)).toBeVisible();
    await page.getByRole('link', { name, exact: true }).first().click();
    await expect(page).toHaveURL(new RegExp(`/uptime/${TENANT}/monitors/\\d+$`));
    await expect(page.getByRole('heading', { name, exact: true })).toBeVisible();
  });

  test('the monitor form shows only the fields of the type and requires its target (1.18)', async ({ page }) => {
    await page.goto(`/uptime/${TENANT}/monitors/new`);
    const type = page.getByLabel('Monitor type');
    const url = page.getByLabel('URL (HTTP/HTTPS)');
    const timeout = page.getByLabel('Request timeout');

    await type.selectOption('http');
    await expect(url).toHaveAttribute('required', '');
    await expect(page.locator('.uptime-input-group__suffix').first()).toHaveText('s');
    await expect(page.locator('details.uptime-form-advanced')).not.toHaveAttribute('open', '');
    await expect(page.getByRole('switch', { name: 'Paused' })).toBeVisible();

    await type.selectOption('push');
    await expect(timeout).toBeHidden();
    await expect(page.getByLabel('Heartbeat retry interval')).toBeHidden();
    await expect(page.getByLabel('Grace')).toBeVisible();
    await expect(url).not.toHaveAttribute('required', '');

    await type.selectOption('ping');
    await expect(page.getByLabel('Port (TCP/SSL)')).toBeHidden();
    await expect(timeout).toBeVisible();

    // The server refuses an HTTP monitor without a URL even when the browser check is bypassed.
    await type.selectOption('http');
    await page.getByLabel('Friendly name').fill(`E2E no url ${Date.now()}`);
    await page.locator('form[data-monitor-form], form.uptime-monitor-form').first().evaluate((form) => form.setAttribute('novalidate', ''));
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByText('Enter the URL to check.')).toBeVisible();
  });

  test('monitor detail shows the backfilled history of a seeded monitor', async ({ page }) => {
    await openDashboard(page);
    await page.getByRole('link', { name: OUTAGE_MONITOR, exact: true }).first().click();
    await expect(page).toHaveURL(new RegExp(`/uptime/${TENANT}/monitors/\\d+$`));
    await expect(page.getByRole('heading', { name: OUTAGE_MONITOR, exact: true })).toBeVisible();
    await expect(page.locator('canvas').first()).toBeVisible();
  });

  test('public status page lists every service', async ({ page }) => {
    const response = await page.goto(`/status/${TENANT}`);
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { name: 'Main', level: 1 })).toBeVisible();
    for (const name of SEEDED_MONITORS) {
      await expect(page.getByText(name, { exact: true })).toBeVisible();
    }
  });

  /** Lazy dialogs (2026-11-23): the tag rows share ONE confirm dialog; each row keeps its own POST form and token. */
  test('tag rows share one delete confirm dialog', async ({ page }) => {
    const name = `e2e-tag-${Date.now()}`;
    await page.goto(`/uptime/${TENANT}/settings/tags`);
    await page.getByLabel('Tag name').fill(name);
    await page.getByRole('button', { name: '+ Add tag' }).click();
    await expect(page.locator('.uptime-tag-list__item', { hasText: name })).toBeVisible();

    await expect(page.locator('dialog[data-nowo-confirm-shared]')).toHaveCount(1);
    await expect(page.locator('.uptime-tag-list dialog')).toHaveCount(0);
    await page.locator('.uptime-tag-list__item', { hasText: name }).getByRole('button', { name: 'Delete' }).click();
    const confirm = page.locator('dialog[open][data-nowo-confirm-shared]');
    await expect(confirm).toBeVisible();
    await expect(confirm).toContainText(name);
    await confirm.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    await expect(page.locator('.uptime-tag-list__item', { hasText: name })).toBeVisible();
  });

  test('settings screens render and navigate', async ({ page }) => {
    await page.goto(`/uptime/${TENANT}/settings`);
    await expect(page.getByRole('heading', { name: 'Settings' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'General' })).toBeVisible();
    for (const section of ['Appearance', 'Monitor history', 'About']) {
      await page.locator('#nowo-ui-content').getByRole('link', { name: section, exact: true }).click();
      await expect(page.getByRole('heading', { name: section })).toBeVisible();
    }
  });
});
