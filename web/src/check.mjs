// Reads the HTML files of a site without a CMS and lists what Silvertrail would get wrong or let through.
// It reads files only, so whatever a script loads once it runs needs the browser check.
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';

const SOURCES = { script: 'src', iframe: 'src', link: 'href', img: 'src', source: 'src', video: 'src', audio: 'src', embed: 'src', object: 'data' };
const LINKS = ['stylesheet', 'preload', 'modulepreload', 'prefetch', 'preconnect', 'dns-prefetch', 'icon'];
const SCRIPT_TYPES = ['', 'text/javascript', 'application/javascript', 'module'];
const ACTIONS = ['accept-all', 'reject-all', 'preferences', 'save', 'close'];
const SKIP = new Set(['node_modules', '.git', 'vendor']);
const markupCommand = (part, language) => `npx @mawiswiss/silvertrail markup ${part}${language === 'en' ? '' : ` --lang=${language}`}`;

const decode = (value) =>
	value
		.replace(/&quot;/g, '"')
		.replace(/&#0?39;|&apos;/g, "'")
		.replace(/&lt;/g, '<')
		.replace(/&gt;/g, '>')
		.replace(/&amp;/g, '&');

export function attributes(tag) {
	const inside = tag.replace(/^<[a-z0-9-]+/i, '').replace(/\/?>$/, '');
	const found = {};
	for (const match of inside.matchAll(/([^\s=/>"']+)(?:\s*=\s*("[^"]*"|'[^']*'|[^\s>"']+))?/g)) {
		const name = match[1].toLowerCase();
		if (!(name in found)) {
			found[name] = match[2] === undefined ? '' : decode(match[2].replace(/^["']|["']$/g, ''));
		}
	}
	return found;
}

// The markup a browser acts on at once: without comments, templates, noscript, textareas and script bodies.
function visible(html) {
	let out = '';
	let at = 0;
	const pattern = /<!--|<(script|template|noscript|textarea)\b[^>]*>/gi;
	pattern.lastIndex = 0;
	let match;
	while ((match = pattern.exec(html))) {
		const start = match.index;
		const tag = (match[1] || '').toLowerCase();
		const close = tag === '' ? html.indexOf('-->', start) : html.toLowerCase().indexOf(`</${tag}`, start);
		const end = close === -1 ? html.length : tag === '' ? close + 3 : html.indexOf('>', close) + 1;
		out += html.slice(at, start) + (tag === 'script' ? match[0] : '');
		at = Math.max(end, start + 1);
		pattern.lastIndex = at;
	}
	return out + html.slice(at);
}

function hostOf(url) {
	try {
		return new URL(url.startsWith('//') ? `https:${url}` : url).hostname.toLowerCase().replace(/^www\./, '');
	} catch {
		return '';
	}
}

function serviceFor(url, services) {
	let parsed;
	try {
		parsed = new URL(url.startsWith('//') ? `https:${url}` : url);
	} catch {
		return null;
	}
	const host = parsed.hostname.toLowerCase();
	const path = parsed.pathname.replace(/^\//, '');
	for (const [id, service] of Object.entries(services)) {
		for (const pattern of service.hosts) {
			const [patternHost, ...rest] = pattern.split('/');
			if ((host === patternHost || host.endsWith(`.${patternHost}`)) && path.startsWith(rest.join('/'))) {
				return id;
			}
		}
	}
	return null;
}

// A preset whose official tag the script adds itself, and the tag ID the URL carries, as gtag's ?id= does.
function presetTag(url, id, presets) {
	let param = '';
	try {
		param = new URL(url.startsWith('//') ? `https:${url}` : url).searchParams.get('id') ?? '';
	} catch {
		return null;
	}
	const file = (src) => src.split('?')[0].replace(/^(https?:)?\/\//, '');
	const fits = (name) => param !== '' && new RegExp(presets[name].tagId.pattern).test(param);
	const tagged = Object.keys(presets).filter((name) => presets[name].tagId);
	const name = tagged.find((each) => fits(each) && presets[each].tags.some((tag) => tag.src && file(tag.src) === file(url))) ?? (tagged.includes(id) ? id : null);
	return name ? { name, tagId: fits(name) ? param : presets[name].tagId.example } : null;
}

function tags(html, name) {
	return [...html.matchAll(new RegExp(`<${name}\\b[^>]*>`, 'gi'))].map((match) => ({ tag: match[0], at: match.index, attributes: attributes(match[0]) }));
}

export function pages(folder) {
	const found = [];
	const walk = (dir) => {
		for (const entry of readdirSync(dir)) {
			if (SKIP.has(entry) || entry.startsWith('.')) {
				continue;
			}
			const path = join(dir, entry);
			if (statSync(path).isDirectory()) {
				walk(path);
			} else if (/\.html?$/i.test(entry)) {
				found.push(path);
			}
		}
	};
	walk(folder);
	return found.sort();
}

// Issues and warnings for one page. Each finding says what to change.
export function checkPage(html, setup, { own = '', exists = null } = {}) {
	const issues = [];
	const warnings = [];
	const lang = attributes(html.match(/<html\b[^>]*>/i)?.[0] ?? '<html>').lang ?? '';

	const scripts = tags(html, 'script');
	const configTag = scripts.find((script) => script.attributes.id === 'silvertrail-config');
	const main = scripts.find((script) => /(^|\/)silvertrail(\.min)?\.js(\?|#|$)/.test(script.attributes.src ?? ''));
	if (!main) {
		issues.push('The page does not load silvertrail.js. Add the head block from the skill, or run npx @mawiswiss/silvertrail markup head.');
	} else {
		if (exists && !exists(main.attributes.src)) {
			issues.push(`${main.attributes.src} is not in the site. Run npx @mawiswiss/silvertrail init, or fix the path.`);
		}
		if ('defer' in main.attributes || 'async' in main.attributes || main.attributes.type === 'module') {
			issues.push('The silvertrail.js tag has defer, async or type="module". Remove them, so it runs before every other script.');
		}
		const first = scripts.find((script) => script !== configTag && SCRIPT_TYPES.includes((script.attributes.type ?? '').trim().toLowerCase()));
		if (first && first !== main) {
			issues.push(`A script runs before silvertrail.js: ${first.tag}. Move the silvertrail.js tag above it, as the first script in the head.`);
		}
		if (!configTag) {
			issues.push('The page has no <script type="application/json" id="silvertrail-config">. Put it right before the silvertrail.js tag.');
		} else if (configTag.at > main.at) {
			issues.push('#silvertrail-config comes after silvertrail.js, which reads it while it runs. Move it above the script tag.');
		}
	}
	let raw = null;
	if (configTag) {
		try {
			raw = JSON.parse(html.slice(configTag.at + configTag.tag.length, html.toLowerCase().indexOf('</script', configTag.at)));
		} catch (error) {
			issues.push(`#silvertrail-config is not valid JSON: ${error.message}`);
		}
	}
	const result = setup.configure(raw ?? {}, { lang });
	if (raw) {
		result.problems.forEach((problem) => issues.push(`Config: ${problem}`));
	}
	const { services } = result.config;
	const presets = setup.presets;
	const others = Object.fromEntries(Object.entries(presets).filter(([id]) => !(id in services)).map(([id, preset]) => [id, preset.service]));
	const known = (id) => id in services || Object.values(services).some((service) => service.group === id);
	const adds = (id) => result.tags.some((tag) => tag.id.startsWith(`silvertrail-${id}-`));

	// What the markup loads from other hosts before anyone agrees, even on a page without the head block.
	const seen = new Set();
	for (const match of visible(html).matchAll(new RegExp(`<(${Object.keys(SOURCES).join('|')})\\b[^>]*>`, 'gi'))) {
		const name = match[1].toLowerCase();
		const found = attributes(match[0]);
		if (name === 'script' && !SCRIPT_TYPES.includes((found.type ?? '').trim().toLowerCase())) {
			continue;
		}
		if (name === 'link' && !String(found.rel ?? '').toLowerCase().split(/\s+/).some((rel) => LINKS.includes(rel))) {
			continue;
		}
		for (const url of [found[SOURCES[name]] ?? '', String(found.srcset ?? '').trim().split(/[\s,]/)[0]]) {
			const host = hostOf(url);
			if (host === '' || host === own || host.endsWith(`.${own}`) || seen.has(`${name} ${host}`)) {
				continue;
			}
			seen.add(`${name} ${host}`);
			const tag = name === 'script' ? presetTag(url, serviceFor(url, services) ?? serviceFor(url, others), presets) : null;
			const id = tag?.name ?? serviceFor(url, services) ?? serviceFor(url, others);
			const named = id ? `${(services[id] ?? presets[id].service).name} (${host})` : host;
			if (tag) {
				issues.push(
					adds(tag.name)
						? `<script src> loads ${named} before consent. Delete it and its inline snippet, because the config's tag_id already adds the official tag after consent.`
						: `<script src> loads ${named} before consent. Delete it and its inline snippet, and set "${tag.name}": { "tag_id": "${tag.tagId}" } in the config's services. Silvertrail then adds the official tag after consent.`,
				);
			} else if (name === 'script') {
				issues.push(
					id
						? `<script src> loads ${named} before consent. Give it type="text/plain" data-silvertrail="${id}".`
						: `<script src> loads ${host} before consent. Add a service for it to the config with "hosts": ["${host}"], then give the tag type="text/plain" data-silvertrail with its ID. Or serve the file yourself.`,
				);
			} else if (name === 'iframe') {
				issues.push(
					id
						? `<iframe> loads ${named} before consent. Put it inside the <template> of the ${id} placeholder that ${markupCommand('embeds', result.language)} prints.`
						: `<iframe> loads ${host} before consent. Add a service for it to the config with "hosts": ["${host}"] and the group "external-media", then put it in a placeholder like the ones ${markupCommand('embeds', result.language)} prints.`,
				);
			} else {
				issues.push(`<${name}> loads ${named} before consent. Serve the file from this site instead.`);
			}
		}
	}

	if (!raw) {
		return { issues, warnings, config: null, result: null, lang };
	}

	for (const script of scripts.filter((each) => each.attributes.type === 'text/plain' && 'data-silvertrail' in each.attributes)) {
		const id = script.attributes['data-silvertrail'];
		const src = script.attributes.src ?? '';
		if (!known(id)) {
			warnings.push(`A held-back script waits for "${id}", which the config does not know, so it never runs. Add the service or fix the ID.`);
		} else if (src !== '' && adds(id) && presetTag(src, serviceFor(src, services), presets)?.name === id) {
			warnings.push(`A held-back script loads ${services[id].name}'s tag, which the config's tag_id already adds, so it would run twice. Delete it and its inline snippet.`);
		}
	}
	for (const placeholder of tags(html, 'div').filter((each) => 'data-silvertrail-embed' in each.attributes)) {
		const id = placeholder.attributes['data-silvertrail-embed'];
		if (!(id in services)) {
			issues.push(`A placeholder waits for "${id}", which the config does not know. Add the service or fix the ID.`);
		}
		const rest = html.slice(placeholder.at);
		const template = rest.search(/<template\b/i);
		const close = rest.search(/<\/template>/i);
		if (template === -1 || close === -1 || !/<iframe\b/i.test(rest.slice(template, close))) {
			issues.push(`The ${id} placeholder has no <template> with the iframe in it.`);
		}
	}

	banner(html, result, issues, warnings, exists);

	const links = /href=["'][^"']*#silvertrail["']|data-silvertrail-open/i.test(html);
	if (!links) {
		warnings.push(`Nothing on the page opens the privacy settings. Add <a href="#silvertrail">…</a>, or the floating button that ${markupCommand('reopen', result.language)} prints.`);
	}
	if (!raw.privacy) {
		warnings.push('The config names no privacy page. Set "privacy" to its URL, so the banner and Silvertrail\'s own service link to it.');
	}
	return { issues, warnings, config: raw, result, lang };
}

function banner(html, result, issues, warnings, exists) {
	const { payload, config, settings } = result;
	const start = html.search(/<dialog\b[^>]*id=["']silvertrail-banner["']/i);
	if (start === -1) {
		if (payload.needsBanner) {
			issues.push(`The page has no banner, so nobody can agree. Add the <dialog id="silvertrail-banner"> that ${markupCommand('banner', result.language)} prints before </body>.`);
		}
		return;
	}
	const end = html.toLowerCase().indexOf('</dialog>', start);
	const markup = html.slice(start, end === -1 ? html.length : end);
	const dialog = attributes(markup.match(/<dialog\b[^>]*>/i)[0]);
	const classes = String(dialog.class ?? '').split(/\s+/);
	if (!classes.includes(`silvertrail--${settings.layout}`)) {
		issues.push(`The banner's class lacks silvertrail--${settings.layout}, the layout the config sets.`);
	}
	if (settings.layout === 'bar' && !classes.includes(`silvertrail--${settings.bar_position}`)) {
		issues.push(`The bar's class lacks silvertrail--${settings.bar_position}, the position the config sets.`);
	}
	for (const action of ACTIONS) {
		if (!markup.includes(`data-silvertrail-action="${action}"`)) {
			issues.push(`The banner has no button with data-silvertrail-action="${action}". Copy it from the banner that ${markupCommand('banner', result.language)} prints.`);
		}
	}
	if (!/data-silvertrail-view=["']preferences["']/.test(markup)) {
		issues.push('The banner has no data-silvertrail-view="preferences" part with the switches.');
	}

	const switches = tags(markup, 'input').filter((input) => 'data-silvertrail-service' in input.attributes);
	const listed = new Map(switches.map((input) => [input.attributes.value, input.attributes['data-group']]));
	for (const [id, service] of Object.entries(config.services)) {
		if (!listed.has(id)) {
			issues.push(`The banner has no switch for ${service.name} ("${id}"). Copy its <li> from the banner that ${markupCommand('banner', result.language)} prints, or one like it for a service of your own.`);
		} else if (listed.get(id) !== service.group) {
			issues.push(`The switch for "${id}" has data-group="${listed.get(id)}", but the service is in "${service.group}".`);
		}
	}
	for (const id of listed.keys()) {
		if (!(id in config.services)) {
			issues.push(`The banner has a switch for "${id}", which the config does not have. Remove its <li> or add the service.`);
		}
	}
	const groups = new Set(tags(markup, 'input').map((input) => input.attributes['data-silvertrail-group']).filter(Boolean));
	for (const id of new Set(Object.values(config.services).map((service) => service.group))) {
		if (!groups.has(id)) {
			issues.push(`The banner has no group switch for "${id}". Copy that group's <li> from the banner that ${markupCommand('banner', result.language)} prints.`);
		}
	}
	for (const id of groups) {
		if (!Object.values(config.services).some((service) => service.group === id)) {
			warnings.push(`The banner lists the group "${id}" without any service in it. Remove its <li>.`);
		}
	}
	if (settings.trail && !markup.includes('data-silvertrail-trail')) {
		warnings.push('The banner has no Trail section, which lists what the page loaded. Copy it from the reference, or set "trail": false.');
	}
	if (exists) {
		const local = tags(markup, 'a').map((link) => link.attributes.href ?? '').filter((href) => href !== '' && !/^(#|[a-z][a-z0-9+.-]*:|\/\/)/i.test(href));
		for (const href of new Set(local.filter((href) => !exists(href)))) {
			warnings.push(`The banner links ${href}, which is not in the site. Fix the link, or delete it when the site has no such page, as with an imprint.`);
		}
	}
}

// Every page of a folder, with what differs between them.
export function checkSite(folder, setup, options = {}) {
	// A path on this site must point at a file in the folder, also as /page for page.html or page/index.html. A full URL is another host, which the leak rules cover.
	const local = (file) => (src) => {
		if (/^([a-z][a-z0-9+.-]*:)?\/\//i.test(src)) {
			return true;
		}
		const path = src.split(/[?#]/)[0];
		const target = path.startsWith('/') ? join(folder, path) : join(dirname(file), path);
		return [target, `${target}.html`, join(target, 'index.html')].some((each) => existsSync(each) && statSync(each).isFile());
	};
	const results = pages(folder).map((file) => ({ file: relative(folder, file), ...checkPage(readFileSync(file, 'utf8'), setup, { ...options, exists: local(file) }) }));
	const configs = new Set(results.filter((page) => page.config).map((page) => JSON.stringify(page.config)));
	const site = [];
	if (configs.size > 1) {
		site.push('The pages carry different configs, so a visitor may be asked again from page to page. Use the same #silvertrail-config everywhere.');
	}
	return { pages: results, warnings: site };
}
