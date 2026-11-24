import { test, expect } from '@playwright/test';
import { collectLeaks } from '../../../testing/expect-no-leaks.mjs';

const outside = (url) => new URL(url).hostname !== '127.0.0.1';

// Nothing reaches another host in these tests. Each request to one is recorded, then refused.
async function offline(page) {
	const contacted = [];
	await page.route('**/*', (route) => {
		if (outside(route.request().url())) {
			contacted.push(route.request().url());
			return route.abort();
		}
		return route.continue();
	});
	return contacted;
}

async function cookie(page, consents, hash, extra = {}) {
	await page.context().addCookies([
		{ name: 'silvertrail', value: encodeURIComponent(JSON.stringify({ n: 1, c: consents, t: 1, h: hash, ...extra })), url: page.url() },
	]);
}

test('a new visitor gets the banner, and nothing leaves the site before a choice', async ({ page }) => {
	const contacted = await offline(page);
	await page.goto('/');
	await expect(page.locator('#silvertrail-banner')).toBeVisible();
	await expect(page.locator('script#silvertrail-google-analytics-0')).toHaveAttribute('type', 'text/plain');
	await expect(page.locator('[data-silvertrail-embed="youtube"]')).toBeVisible();
	await page.waitForTimeout(500);
	expect(contacted).toEqual([]);
});

test('expectNoLeaks finds no other host before a choice', async ({ page }) => {
	expect(await collectLeaks(page, '/')).toEqual([]);
});

test('Google Analytics loads only after Accept, after Consent Mode set its default', async ({ page }) => {
	const contacted = await offline(page);
	await page.goto('/');
	const first = await page.evaluate(() => window.dataLayer[0]);
	expect([first[0], first[1], first[2].analytics_storage]).toEqual(['consent', 'default', 'denied']);
	await page.getByRole('button', { name: 'Accept all' }).click();
	await expect(page.locator('#silvertrail-banner')).toBeHidden();
	await expect.poll(() => contacted.some((url) => url.startsWith('https://www.googletagmanager.com/gtag/js?id=G-DEMO12345'))).toBe(true);
	await expect.poll(() => contacted.some((url) => url.startsWith('https://js.hs-scripts.com/'))).toBe(true);
	const update = await page.evaluate(() => [...window.dataLayer].find((entry) => entry[0] === 'consent' && entry[1] === 'update'));
	expect(update[2]).toEqual({ analytics_storage: 'granted' });
});

test('the page language picks the script texts', async ({ page }) => {
	await offline(page);
	await page.goto('/de/');
	expect(await page.evaluate(() => window.silvertrailConfig.texts.none)).toBe('Nichts von anderen Websites.');
});

test('a returning visitor who allowed YouTube never sees its placeholder', async ({ page }) => {
	await offline(page);
	await page.goto('/');
	const hash = await page.evaluate(() => window.silvertrailConfig.hash);
	// As "Always allow YouTube" on its placeholder stores it: a partial choice, so the banner still asks.
	await cookie(page, ['youtube'], hash, { p: 1 });
	const navigation = page.goto('/?slow', { waitUntil: 'commit' });
	await navigation;
	await page.waitForTimeout(700);
	expect(await page.locator('[data-silvertrail-embed="youtube"]').isVisible()).toBe(false);
	await page.waitForLoadState('load');
	await expect(page.locator('iframe[src*="youtube-nocookie.com/embed/aqz-KE-bpKQ"]')).toBeAttached();
	await expect(page.locator('[data-silvertrail-embed]')).toHaveCount(0);
	await expect(page.locator('#silvertrail-banner')).toBeVisible();
});

test('a choice made for other services asks again', async ({ page }) => {
	await offline(page);
	await page.goto('/');
	await cookie(page, ['google-analytics', 'hubspot', 'youtube', 'vimeo', 'google-maps'], '00000000');
	await page.reload();
	await expect(page.locator('#silvertrail-banner')).toBeVisible();
	await expect(page.locator('script#silvertrail-google-analytics-0')).toHaveAttribute('type', 'text/plain');
});

test('a choice for the same services is kept', async ({ page }) => {
	await offline(page);
	await page.goto('/');
	await page.getByRole('button', { name: 'Only essential' }).click();
	await page.reload();
	await page.waitForTimeout(300);
	await expect(page.locator('#silvertrail-banner')).toBeHidden();
	expect(await page.evaluate(() => window.silvertrail.decided())).toBe(true);
});
