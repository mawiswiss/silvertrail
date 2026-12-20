// The check on the demo, on broken pages, on core's own reference markup, and the files init writes.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, readdirSync, writeFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { checkPage, checkSite } from '../src/check.mjs';
import { load } from '../src/load.mjs';

const root = new URL('../../', import.meta.url);
const path = (relative) => new URL(relative, root).pathname;
const data = JSON.parse(readFileSync(path('build/web/data.json'), 'utf8'));
const setup = load(path('web/src/setup.js'), data);
const demo = readFileSync(path('web/demo/index.html'), 'utf8');
const bin = path('build/silvertrail-web/bin/silvertrail.mjs');

test('the demo has no issue and no warning', () => {
	const { issues, warnings } = checkPage(demo, setup);
	assert.deepEqual([issues, warnings], [[], []]);
});

test('a deferred script, an outside font, a bare iframe and a missing button are issues, each with its fix', () => {
	const broken = demo
		.replace('<script src="/silvertrail/silvertrail.js"></script>', '<script src="/silvertrail/silvertrail.js" defer></script><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter">')
		.replace('<p><a href="#silvertrail">', '<iframe src="https://www.youtube.com/embed/xyz"></iframe><p><a href="#silvertrail">')
		.replace(/<button[^>]*data-silvertrail-action="reject-all"[^>]*>[^<]*<\/button>/, '');
	const { issues } = checkPage(broken, setup);
	assert.equal(issues.length, 4);
	assert.match(issues[0], /defer/);
	assert.match(issues[1], /fonts\.googleapis\.com/);
	assert.match(issues[2], /YouTube.*placeholder/);
	assert.match(issues[3], /reject-all/);
});

test('a script before Silvertrail and a banner that misses a service are issues', () => {
	const broken = demo
		.replace('<link rel="stylesheet" href="/silvertrail/silvertrail.css">', '<script src="/app.js"></script>')
		.replace(/<li class="silvertrail__service">\s*<label class="silvertrail__switch">\s*<input[^>]*value="hubspot"[\s\S]*?<\/li>/, '');
	const { issues } = checkPage(broken, setup);
	assert.match(issues.join('\n'), /A script runs before silvertrail\.js/);
	assert.match(issues.join('\n'), /no switch for HubSpot/);
});

test('a page without the head block still gets every leak, and a preset tag the config line that replaces it', () => {
	const bare =
		'<!doctype html><html lang="en"><head><script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST12345"></script><script async src="https://www.googletagmanager.com/gtag/js?id=AW-123456"></script>' +
		'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter"></head><body><iframe src="https://www.youtube.com/embed/xyz"></iframe></body></html>';
	const { issues } = checkPage(bare, setup);
	assert.equal(issues.length, 4);
	assert.match(issues[0], /does not load silvertrail\.js/);
	assert.match(issues[1], /Google Analytics.*Delete it and its inline snippet, and set "google-analytics": \{ "tag_id": "G-TEST12345" \}/);
	assert.doesNotMatch(issues[1], /text\/plain/);
	assert.match(issues[2], /fonts\.googleapis\.com/);
	assert.match(issues[3], /YouTube.*placeholder/);
	assert.match(checkPage(bare.replace('G-TEST12345', 'AW-123456'), setup).issues[1], /"google-ads": \{ "tag_id": "AW-123456" \}/);
});

test('a preset tag the config already adds is deleted, not held back, and a held-back copy is a warning', () => {
	const tag = '<script async src="https://www.googletagmanager.com/gtag/js?id=G-DEMO12345"></script>';
	const loose = checkPage(demo.replace('</head>', `${tag}</head>`), setup).issues;
	assert.equal(loose.length, 1);
	assert.match(loose[0], /Delete it and its inline snippet, because the config's tag_id already adds the official tag/);
	const held = checkPage(demo.replace('</head>', `${tag.replace('<script async', '<script type="text/plain" data-silvertrail="google-analytics" async')}</head>`), setup);
	assert.deepEqual(held.issues, []);
	assert.match(held.warnings.join('\n'), /Google Analytics's tag, which the config's tag_id already adds, so it would run twice/);
});

test('a banner link to a page the site lacks is a warning, and /page finds page.html or page/index.html', () => {
	const folder = mkdtempSync(join(tmpdir(), 'silvertrail-links-'));
	writeFileSync(join(folder, 'index.html'), demo);
	const before = checkSite(folder, setup).pages[0].warnings;
	assert.equal(before.length, 2);
	assert.match(before.join('\n'), /links \/privacy\.html, which is not in the site/);
	assert.match(before.join('\n'), /links \/imprint\.html, which is not in the site.*imprint/);
	writeFileSync(join(folder, 'index.html'), demo.replace('href="/imprint.html"', 'href="/imprint"'));
	writeFileSync(join(folder, 'imprint.html'), '');
	mkdirSync(join(folder, 'privacy.html'));
	writeFileSync(join(folder, 'privacy.html', 'index.html'), '');
	assert.deepEqual(checkSite(folder, setup).pages.find((page) => page.file === 'index.html').warnings, []);
});

for (const lang of ['en', 'de']) {
	test(`core's reference banner and placeholders pass the check in ${lang}`, () => {
		const banner = readFileSync(path(`build/silvertrail-web/reference/banner.${lang}.html`), 'utf8');
		const embeds = readFileSync(path(`build/silvertrail-web/reference/embeds.${lang}.html`), 'utf8');
		const services = {};
		for (const [id, preset] of Object.entries(data.presets)) {
			services[id] = preset.tagId ? { tag_id: preset.tagId.example } : {};
		}
		services.hubspot = { group: 'marketing', name: 'HubSpot', hosts: ['js.hs-scripts.com'] };
		const page = `<!doctype html><html lang="${lang}"><head><script type="application/json" id="silvertrail-config">${JSON.stringify({ services, privacy: '/privacy.html' })}</script><script src="/silvertrail/silvertrail.js"></script></head><body><a href="#silvertrail">x</a>${embeds}${banner}</body></html>`;
		const { issues, warnings } = checkPage(page, setup);
		assert.deepEqual([issues, warnings], [[], []]);
	});
}

test('the reference markup in the skill is what core renders now', (context) => {
	const fresh = mkdtempSync(join(tmpdir(), 'silvertrail-reference-'));
	try {
		execFileSync('php', [path('scripts/build-web-reference.php'), fresh]);
	} catch {
		context.skip('PHP is needed to render the reference.');
		return;
	}
	for (const file of readdirSync(fresh)) {
		assert.equal(readFileSync(join(fresh, file), 'utf8'), readFileSync(path(`skills/silvertrail/web/${file}`), 'utf8'), `${file} is stale. Run php scripts/build-web-reference.php.`);
	}
});

test('the docs in the skill are the HTML copy of docs/ now', () => {
	const fresh = mkdtempSync(join(tmpdir(), 'silvertrail-skill-docs-'));
	execFileSync('node', [path('scripts/build-skill-docs.mjs'), fresh]);
	assert.deepEqual(readdirSync(path('skills/silvertrail/docs')).sort(), readdirSync(fresh).sort(), 'The skill holds other pages than docs/. Run node scripts/build-skill-docs.mjs.');
	for (const file of readdirSync(fresh)) {
		assert.equal(readFileSync(path(`skills/silvertrail/docs/${file}`), 'utf8'), readFileSync(join(fresh, file), 'utf8'), `${file} is stale. Run node scripts/build-skill-docs.mjs.`);
	}
});

test('the skill installs no plugin and adds no MCP server the plugin directory cannot review', () => {
	const files = readdirSync(path('skills/silvertrail'), { recursive: true }).filter((file) => file.endsWith('.md'));
	for (const file of files) {
		assert.doesNotMatch(readFileSync(path(`skills/silvertrail/${file}`), 'utf8'), /mcp add|skills add|\/plugin install|npx -y/, `${file} has a step the plugin directory refuses. Put it between <!-- skill: leave out --> and <!-- skill: end --> in docs/.`);
	}
});

test('pages with different configs get a warning', () => {
	const folder = mkdtempSync(join(tmpdir(), 'silvertrail-site-'));
	writeFileSync(join(folder, 'a.html'), demo);
	writeFileSync(join(folder, 'b.html'), demo.replace('G-DEMO12345', 'G-OTHER9999'));
	assert.equal(checkSite(folder, setup).warnings.length, 1);
});

test('init copies the files, writes gpc.json and keeps one block in AGENTS.md', { skip: !existsSync(bin) && 'Run scripts/build-web.sh first.' }, () => {
	const folder = mkdtempSync(join(tmpdir(), 'silvertrail-init-'));
	writeFileSync(join(folder, 'AGENTS.md'), '# Site\n\nOwn notes.\n');
	for (let run = 0; run < 2; run++) {
		const { status } = spawnSync(process.execPath, [bin, 'init', folder], { encoding: 'utf8' });
		assert.equal(status, 0);
	}
	for (const file of ['silvertrail/silvertrail.js', 'silvertrail/silvertrail.css', 'silvertrail/webmcp.js', '.well-known/gpc.json']) {
		assert.ok(existsSync(join(folder, file)), file);
	}
	const agents = readFileSync(join(folder, 'AGENTS.md'), 'utf8');
	assert.match(agents, /^# Site\n\nOwn notes\.\n/);
	assert.equal(agents.match(/<!-- silvertrail -->/g).length, 1);
	assert.match(agents, /npx @mawiswiss\/silvertrail validate/);
});

test('validate on the shell exits with 1 on an issue and 0 when clean', { skip: !existsSync(bin) && 'Run scripts/build-web.sh first.' }, () => {
	const folder = mkdtempSync(join(tmpdir(), 'silvertrail-check-'));
	writeFileSync(join(folder, 'index.html'), demo);
	const missing = spawnSync(process.execPath, [bin, 'validate', folder, '--json'], { encoding: 'utf8' });
	assert.equal(missing.status, 1);
	assert.match(JSON.parse(missing.stdout).pages[0].issues[0], /silvertrail\.js is not in the site/);
	spawnSync(process.execPath, [bin, 'init', folder, '--no-agents']);
	assert.equal(spawnSync(process.execPath, [bin, 'validate', folder]).status, 0);
	const old = spawnSync(process.execPath, [bin, 'check', folder], { encoding: 'utf8' });
	assert.equal(old.status, 0);
	assert.match(old.stderr, /check is now validate/);
	const nowhere = spawnSync(process.execPath, [bin, 'validate', join(folder, 'missing')], { encoding: 'utf8' });
	assert.equal(nowhere.status, 2);
	assert.match(nowhere.stderr, /There is no folder/);
	writeFileSync(join(folder, 'index.html'), demo.replace('<p><a href="#silvertrail">', '<iframe src="https://www.youtube.com/embed/xyz"></iframe><p><a href="#silvertrail">'));
	const run = spawnSync(process.execPath, [bin, 'validate', folder, '--json'], { encoding: 'utf8' });
	assert.equal(run.status, 1);
	assert.equal(JSON.parse(run.stdout).issues, 1);
});
