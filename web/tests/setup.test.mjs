// Holds the setup to core: the script data of WordPress's reference site, and core's problems with a broken config.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { load } from '../src/load.mjs';

const root = new URL('../../', import.meta.url);
const data = JSON.parse(readFileSync(new URL('build/web/data.json', root), 'utf8'));
const setup = load(new URL('web/src/setup.js', root), data);

// The site from core/tests/SameOnEveryHost.php, the way a page without a CMS sets it up.
const same = {
	layout: 'box',
	appearance: 'dark',
	require_choice: true,
	expiry_months: 3,
	gpc: false,
	trail: false,
	services: {
		'google-analytics': { tag_id: 'G-SAME0001' },
		hubspot: {
			group: 'marketing',
			name: 'HubSpot',
			provider: 'HubSpot, Inc.',
			purpose: 'Tracks form conversions & visits.',
			privacy_url: 'https://legal.hubspot.com/privacy-policy?a=1&b=2',
			hosts: ['js.hs-scripts.com'],
		},
	},
	texts: { en: { accept_all: 'Yes & go', intro: 'We use cookies &amp; similar <b>things</b>.' } },
	privacy: 'https://example.test/privacy?a=1&b=2',
};

test('the script data equals what WordPress gives for the same site', () => {
	const { payload, problems } = setup.configure(same);
	const reference = JSON.parse(readFileSync(new URL('core/tests/fixtures/same/payload.json', root), 'utf8'));
	const { hash, ...rest } = payload;
	assert.deepEqual(problems, []);
	assert.deepEqual(rest, reference);
	assert.match(hash, /^[0-9a-f]{8}$/);
});

test('a broken config gives the problems core finds, in its words', (context) => {
	const file = new URL('web/tests/fixtures/broken.json', root);
	let expected;
	try {
		expected = JSON.parse(execFileSync('php', [new URL('scripts/build-web-data.php', root).pathname, file.pathname], { encoding: 'utf8' }));
	} catch {
		context.skip('PHP is needed to ask core.');
		return;
	}
	assert.deepEqual(setup.configure(JSON.parse(readFileSync(file, 'utf8'))).problems, expected);
});

test('the official tag carries the ID, quoted in code and encoded in a URL', () => {
	const { tags } = setup.configure({ services: { 'google-analytics': { tag_id: 'G-ABC123' } } });
	assert.deepEqual(
		tags.map(({ id, service, src }) => [id, service, src]),
		[
			['silvertrail-google-analytics-0', 'google-analytics', 'https://www.googletagmanager.com/gtag/js?id=G-ABC123'],
			['silvertrail-google-analytics-1', 'google-analytics', ''],
		],
	);
	assert.match(tags[1].code, /gtag\('config',"G-ABC123"\)/);
});

test('the hash changes with the services that need consent, not with the order', () => {
	const one = setup.configure({ services: { 'google-analytics': { tag_id: 'G-A1' } } }).payload.hash;
	assert.equal(setup.configure({ services: { 'google-analytics': { tag_id: 'G-B2' } } }).payload.hash, one);
	assert.notEqual(setup.configure({ services: { 'google-analytics': { tag_id: 'G-A1' }, vimeo: false } }).payload.hash, one);
	assert.equal(setup.hash(['b', 'a']), setup.hash(['a', 'b']));
});

test('the page language picks the texts, and an unknown one falls back to English', () => {
	assert.equal(setup.configure({}, { lang: 'de-CH' }).payload.texts.none, data.languages.de.texts.trail_none);
	assert.equal(setup.configure({ locale: 'de' }).language, 'de');
	assert.equal(setup.configure({}, { lang: 'fr' }).language, 'en');
});

test('Silvertrail switched off holds nothing back and asks nobody', () => {
	const { payload, tags } = setup.configure({ enabled: false, services: { 'google-analytics': { tag_id: 'G-A1' } } });
	assert.deepEqual(payload.essential, Object.keys(payload.services));
	assert.equal(payload.needsBanner, false);
	assert.deepEqual(tags, []);
});

test('Consent Mode starts denied and takes a stored choice only for the same services', () => {
	const result = setup.configure({ services: { 'google-analytics': { tag_id: 'G-A1' } } });
	const cookie = (h) => 'silvertrail=' + encodeURIComponent(JSON.stringify({ n: 1, c: ['google-analytics'], h }));
	const calls = setup.consentMode(result, cookie(result.payload.hash), false);
	assert.equal(calls[0][2].analytics_storage, 'denied');
	assert.deepEqual(calls.at(-1), ['consent', 'update', { analytics_storage: 'granted' }]);
	assert.equal(setup.consentMode(result, cookie('00000000'), false).length, 2);
	assert.deepEqual(setup.consentMode(setup.configure({}), '', false), []);
});
