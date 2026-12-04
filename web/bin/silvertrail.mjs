#!/usr/bin/env node
// Silvertrail for pages without a CMS: validate a site, set one up, and print the markup a page carries.
import { copyFileSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { createRequire } from 'node:module';
import { extname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { checkSite, pages } from '../lib/check.mjs';
import { load } from '../lib/load.mjs';

const pkg = fileURLToPath(new URL('..', import.meta.url));
const data = JSON.parse(readFileSync(join(pkg, 'lib/data.json'), 'utf8'));
const setup = load(join(pkg, 'lib/setup.js'), data);
const FILES = ['silvertrail.js', 'silvertrail.css', 'webmcp.js'];
const AGENTS = `
<!-- silvertrail -->
## Consent

This site uses Silvertrail without a CMS. Every page loads \`/silvertrail/silvertrail.js\` as its first script, right after \`<script type="application/json" id="silvertrail-config">\`. A script from another site gets \`type="text/plain" data-silvertrail="<service>"\`, an embed goes into Silvertrail's placeholder, and each page carries the banner. \`npx @mawiswiss/silvertrail markup\` prints that markup, and https://silvertrail.marcwieland.name/docs/html/index.md is the reference. Run \`npx @mawiswiss/silvertrail validate\` after every change, and fix what it reports.
<!-- /silvertrail -->
`;

const [given = 'help', ...rest] = process.argv.slice(2);
const command = given === 'check' ? 'validate' : given;
if (given === 'check') {
	console.error('check is now validate, and Silvertrail 2.0 drops check. Run npx @mawiswiss/silvertrail validate instead, and replace check with validate wherever the project names it, such as AGENTS.md.');
}
const flags = Object.fromEntries(
	rest
		.filter((arg) => arg.startsWith('--'))
		.map((arg) => {
			const [key, value = true] = arg.slice(2).split('=');
			return [key, value];
		}),
);
const args = rest.filter((arg) => !arg.startsWith('--'));
const folder = resolve(args[0] && command !== 'markup' ? args[0] : '.');

function help() {
	console.log(`Usage: npx @mawiswiss/silvertrail <command>

  validate [folder]     Lists what is wrong or loads before consent in every HTML file.
                        --browser also opens the pages with the project's Playwright.
                        --host=example.com counts that host as the site's own.
                        --json prints the findings as JSON.
  init [folder]         Copies silvertrail.js, silvertrail.css and webmcp.js to silvertrail/,
                        writes .well-known/gpc.json and adds four lines to AGENTS.md.
                        --no-agents leaves AGENTS.md alone.
  update [folder]       Copies the files from this version again.
  markup <part>         Prints the markup a page carries: head, banner, embeds or reopen.
                        --lang=de prints it in German.`);
}

function copy(target) {
	mkdirSync(join(target, 'silvertrail'), { recursive: true });
	for (const file of FILES) {
		copyFileSync(join(pkg, file), join(target, 'silvertrail', file));
	}
	console.log(`Copied ${FILES.join(', ')} to ${join(target, 'silvertrail')}.`);
}

function init(target) {
	copy(target);
	const gpc = join(target, '.well-known/gpc.json');
	if (!existsSync(gpc)) {
		mkdirSync(join(target, '.well-known'), { recursive: true });
		writeFileSync(gpc, JSON.stringify({ gpc: true, lastUpdate: new Date().toISOString().slice(0, 10) }, null, 2) + '\n');
		console.log('Wrote .well-known/gpc.json, which tells browsers this site honours Global Privacy Control.');
	}
	if (!flags['no-agents']) {
		const file = join(target, 'AGENTS.md');
		const current = existsSync(file) ? readFileSync(file, 'utf8') : '';
		const without = current.replace(/\n?<!-- silvertrail -->[\s\S]*?<!-- \/silvertrail -->\n?/, '\n');
		writeFileSync(file, without.trimEnd() + (without.trim() === '' ? '' : '\n') + AGENTS);
		console.log('Added the Silvertrail lines to AGENTS.md.');
	}
	console.log('Next: add the head block to each page (npx @mawiswiss/silvertrail markup head), then run npx @mawiswiss/silvertrail validate.');
	console.log(data.license);
}

function markup(part, lang) {
	const code = setup.language(lang);
	if (part === 'head') {
		console.log(`<link rel="stylesheet" href="/silvertrail/silvertrail.css">
<script type="application/json" id="silvertrail-config">
{ "services": { "google-analytics": { "tag_id": "G-XXXXXXXXXX" } }, "privacy": "/privacy.html" }
</script>
<script src="/silvertrail/silvertrail.js"></script>`);
		return;
	}
	const file = join(pkg, 'reference', `${part}.${code}.html`);
	if (!['banner', 'embeds', 'reopen'].includes(part) || !existsSync(file)) {
		console.error('Name a part: head, banner, embeds or reopen.');
		process.exitCode = 2;
		return;
	}
	process.stdout.write(readFileSync(file, 'utf8'));
}

const TYPES = { '.html': 'text/html', '.htm': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.css': 'text/css', '.json': 'application/json', '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2' };

// Opens each page in the project's Playwright and runs the Leak check's scenarios, with every request to another host blocked.
async function browser(target, files) {
	let chromium;
	try {
		({ chromium } = createRequire(join(target, 'package.json'))('playwright'));
	} catch {
		try {
			({ chromium } = createRequire(join(target, 'package.json'))('@playwright/test'));
		} catch {
			return ['--browser needs Playwright in the project: npm install --save-dev @playwright/test, then npx playwright install chromium.'];
		}
	}
	const server = createServer((request, response) => {
		const path = decodeURIComponent(new URL(request.url, 'http://localhost').pathname);
		let file = join(target, path);
		if (existsSync(file) && !extname(file)) {
			file = join(file, 'index.html');
		}
		if (!file.startsWith(target) || !existsSync(file)) {
			response.writeHead(404).end();
			return;
		}
		response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream' }).end(readFileSync(file));
	});
	await new Promise((done) => server.listen(0, '127.0.0.1', done));
	const base = `http://127.0.0.1:${server.address().port}/`;
	const { checkConsent, describeFindings } = await import(pathToFileURL(join(pkg, 'testing/expect-no-leaks.mjs')).href);
	const instance = await chromium.launch();
	try {
		const context = await instance.newContext();
		await context.route('**/*', (route) => (new URL(route.request().url()).hostname === '127.0.0.1' ? route.continue() : route.abort()));
		const page = await context.newPage();
		const urls = files.map((file) => base + file.split('\\').join('/'));
		return describeFindings(await checkConsent(page, urls, { wait: 500 }));
	} catch (error) {
		return [`The browser check stopped: ${error.message}`];
	} finally {
		await instance.close();
		server.close();
	}
}

async function validate(target) {
	if (!existsSync(target)) {
		console.error(`There is no folder ${target}.`);
		process.exitCode = 2;
		return;
	}
	if (pages(target).length === 0) {
		console.error(`No HTML files in ${target}.`);
		process.exitCode = 2;
		return;
	}
	const report = checkSite(target, setup, { own: typeof flags.host === 'string' ? flags.host.replace(/^www\./, '') : '' });
	if (flags.browser) {
		const found = await browser(target, report.pages.filter((page) => page.result).map((page) => page.file));
		report.browser = found;
	}
	const issues = report.pages.reduce((sum, page) => sum + page.issues.length, 0) + (report.browser?.length ?? 0);
	const warnings = report.pages.reduce((sum, page) => sum + page.warnings.length, 0) + report.warnings.length;
	if (flags.json) {
		console.log(JSON.stringify({ issues, warnings, pages: report.pages.map(({ file, issues: i, warnings: w }) => ({ file, issues: i, warnings: w })), site: report.warnings, browser: report.browser ?? null }, null, 2));
	} else {
		for (const page of report.pages.filter((each) => each.issues.length + each.warnings.length > 0)) {
			console.log(page.file);
			page.issues.forEach((line) => console.log(`  issue    ${line}`));
			page.warnings.forEach((line) => console.log(`  warning  ${line}`));
		}
		report.warnings.forEach((line) => console.log(`warning  ${line}`));
		if (report.browser?.length) {
			console.log('In the browser');
			report.browser.forEach((line) => console.log(`  issue    ${line}`));
		}
		const count = report.pages.length;
		if (issues === 0) {
			console.log(`Silvertrail found no issue in ${count} page${count === 1 ? '' : 's'}${warnings ? `, and ${warnings} warning${warnings === 1 ? '' : 's'}` : ''}.`);
			console.log(data.license);
		} else {
			console.log(`${issues} issue${issues === 1 ? '' : 's'} and ${warnings} warning${warnings === 1 ? '' : 's'} in ${count} page${count === 1 ? '' : 's'}.`);
		}
	}
	process.exitCode = issues > 0 ? 1 : 0;
}

switch (command) {
	case 'validate':
		await validate(folder);
		break;
	case 'init':
		init(folder);
		break;
	case 'update':
		copy(folder);
		break;
	case 'markup':
		markup(args[0], typeof flags.lang === 'string' ? flags.lang : 'en');
		break;
	default:
		help();
}
