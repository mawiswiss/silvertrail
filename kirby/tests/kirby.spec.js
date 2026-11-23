import { test, expect } from '@playwright/test';
import { readdirSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const pages = fileURLToPath(new URL('../../build/kirby-site/site/cache/127.0.0.1_8895/pages', import.meta.url));
const outside = /^https?:\/\/(?!127\.0\.0\.1[:/])/;

test.beforeEach(async ({ context }) => {
	// Keeps the run offline. Each outside request still reaches the route, so a test can count them.
	await context.route(outside, (route) => route.fulfill({ status: 200, contentType: 'text/javascript', body: '' }));
});

test('asks before anything from another site loads', async ({ page }) => {
	const requests = [];
	page.on('request', (request) => outside.test(request.url()) && requests.push(request.url()));
	await page.goto('/');

	await expect(page.getByRole('dialog', { name: 'Privacy settings' })).toBeVisible();
	await expect(page.locator('script[type="text/plain"][data-silvertrail="google-analytics"]')).toHaveCount(2);
	await expect(page.locator('script[type="text/plain"][data-silvertrail="confetti"]')).toHaveCount(2);
	await expect(page.locator('[data-silvertrail-embed="youtube"]')).toBeAttached();
	await expect(page.locator('[data-silvertrail-embed="openstreetmap"]')).toBeAttached();
	await expect(page.locator('iframe')).toHaveCount(0);
	expect(requests).toEqual([]);
});

test('loads everything after Accept all', async ({ page }) => {
	await page.goto('/');
	await page.getByRole('button', { name: 'Accept all' }).click();

	await expect(page.locator('script[type="text/plain"][data-silvertrail]')).toHaveCount(0);
	await expect(page.locator('iframe')).toHaveCount(2);
	await expect.poll(() => page.evaluate(() => window.silvertrail.has('statistics'))).toBe(true);
	await expect.poll(() => page.evaluate(() => typeof window.gtag)).toBe('function');
});

test('one embed loads from its placeholder and the footer link reopens the choice', async ({ page }) => {
	await page.goto('/');
	await page.getByRole('button', { name: 'Only essential' }).click();
	await page.locator('[data-silvertrail-embed="youtube"]').getByRole('button', { name: 'Load content' }).click();

	await expect(page.locator('iframe[src*="youtube.com"]')).toHaveCount(1);
	await expect(page.locator('iframe[src*="openstreetmap.org"]')).toHaveCount(0);

	await page.getByRole('link', { name: 'Privacy settings' }).click();
	await expect(page.getByRole('dialog', { name: 'Privacy settings' })).toBeVisible();
	await expect(page.getByRole('button', { name: 'Save choices' })).toBeVisible();
});

test('a page without head and body end tags gets the banner', async ({ page }) => {
	await page.goto('/bare');

	await expect(page.getByRole('dialog', { name: 'Privacy settings' })).toBeVisible();
	await expect(page.locator('script[type="text/plain"][src*="G-BARE"]')).toHaveCount(1);
	await expect(page.locator('[data-silvertrail-embed="vimeo"]')).toBeAttached();
});

test('a fragment is gated but gets no banner', async ({ request }) => {
	const html = await (await request.get('/fragment')).text();

	expect(html).toContain('data-silvertrail-embed="youtube"');
	expect(html).not.toContain('silvertrail-banner');
	expect(html).not.toContain('silvertrailConfig');
});

test('a page from the page cache still waits for consent', async ({ request }) => {
	await request.get('/');
	const cached = await (await request.get('/')).text();

	expect(cached).toContain('type="text/plain" data-silvertrail="google-analytics"');
	const home = readdirSync(pages).find((file) => file.startsWith('home-'));
	expect(home).toBeTruthy();
	expect(JSON.parse(readFileSync(`${pages}/${home}`, 'utf8')).value.html).toContain('data-silvertrail-embed="youtube"');
});

test('answers Global Privacy Control', async ({ page, request }) => {
	expect(await (await request.get('/.well-known/gpc.json')).json()).toEqual({ gpc: true, lastUpdate: '2026-11-23' });

	await page.addInitScript(() => Object.defineProperty(Navigator.prototype, 'globalPrivacyControl', { get: () => true }));
	await page.goto('/');
	await expect(page.getByRole('dialog', { name: 'Privacy settings' })).toBeHidden();
	expect(await page.evaluate(() => window.silvertrail.has('statistics'))).toBe(false);
});
