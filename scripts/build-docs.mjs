import { mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { Marked, Renderer, TextRenderer } from 'marked';
import { PLATFORMS, SITE, forPlatform, note } from './docs-platform.mjs';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const SOURCE = 'https://github.com/mawiswiss/silvertrail/blob/main';
const SUMMARY = 'Silvertrail is a consent framework for the web, on WordPress, Kirby and any HTML page. It is the one place where a site handles everything it loads from other servers: it holds each service back until the visitor agrees, asks through a cookie banner for now, and passes the choice on to Google Consent Mode, other code on the site and the site\'s own scripts. Agents set it up and check it on the shell, through abilities over MCP and with WebMCP tools. These pages are the complete reference for developers and their agents, with code for each platform where they differ.';

const read = (path) => readFileSync(join(ROOT, path), 'utf8');
const write = (path, content) => {
	mkdirSync(dirname(join(ROOT, path)), { recursive: true });
	writeFileSync(join(ROOT, path), content);
};

const escape = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const unescape = (text) => text.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#39;/g, "'").replace(/&amp;/g, '&');

const version = read('silvertrail.php').match(/^ \* Version:\s+(\S+)$/m)[1];
const template = read('scripts/docs-template.html');

const index = read('docs/README.md');
const listed = [...index.slice(index.indexOf('\n## Pages\n')).matchAll(/^- \[([^\]]+)\]\(([a-z-]+)\.md\): (.+)$/gm)].map(([, label, name, summary]) => ({ label, name, summary }));
const unlisted = readdirSync(join(ROOT, 'docs')).filter((file) => file.endsWith('.md') && file !== 'README.md' && !listed.some((page) => `${page.name}.md` === file));
if (listed.length === 0 || unlisted.length > 0) {
	throw new Error(`docs/README.md must list every page under "## Pages". Missing: ${unlisted.join(', ') || 'all'}.`);
}

const pages = [{ label: 'Overview', name: 'README', summary: 'how Silvertrail works, how to install it and what differs between WordPress, Kirby and HTML.' }, ...listed].map((page) => ({
	...page,
	file: `docs/${page.name}.md`,
	path: page.name === 'README' ? '/docs/' : `/docs/${page.name}/`,
	markdown: page.name === 'README' ? '/docs/index.md' : `/docs/${page.name}.md`,
	copy: page.name === 'README' ? 'index' : page.name,
}));
const ids = PLATFORMS.map((name) => name.toLowerCase());
if (pages.some((page) => ids.includes(page.name))) {
	throw new Error(`No page may be named ${ids.join(', ')}, because each platform's copy of the docs lives at /docs/<platform>/.`);
}
const byFile = new Map(pages.map((page) => [`${page.name}.md`, page]));

function resolve(href, format, platform = '') {
	if (/^([a-z]+:|#)/i.test(href)) {
		return href;
	}
	const [target, hash = ''] = href.split('#');
	const anchor = hash ? `#${hash}` : '';
	const page = byFile.get(target);
	if (page) {
		if (format === 'html') {
			return `${page.path}${anchor}`;
		}
		return platform ? `${SITE}/docs/${platform.toLowerCase()}/${page.copy}.md${anchor}` : `${SITE}${page.markdown}${anchor}`;
	}
	return `${SOURCE}/${new URL(target, 'https://x/docs/').pathname.slice(1)}${anchor}`;
}

function markdownFor(page, platform = '') {
	const source = platform ? forPlatform(read(page.file), platform, page.file) : read(page.file);
	const linked = source
		.split(/(^```[\s\S]*?^```)/m)
		.map((part) => (part.startsWith('```') ? part : part.replace(/\]\(([^)\s]+)\)/g, (match, href) => `](${resolve(href, 'md', platform)})`)))
		.join('');
	if (!platform) {
		return linked;
	}
	const others = PLATFORMS.filter((name) => name !== platform).map((name) => `[${name}](${SITE}/docs/${name.toLowerCase()}/${page.copy}.md)`);
	return linked.replace(/^(# .+\n)/, `$1\n${note(platform, `The same page for ${others.join(' and ')}.`)}\n`);
}

function platformOf(token) {
	const label = token?.type === 'code' ? (token.lang ?? '').match(/^\S*\s+(.+)$/)?.[1] : undefined;
	if (label !== undefined && !PLATFORMS.includes(label)) {
		throw new Error(`A code block names "${label}", which is not one of ${PLATFORMS.join(', ')}.`);
	}
	return label;
}

function platformTabs(tokens, marked, file) {
	const grouped = [];
	let count = 0;
	for (let index = 0; index < tokens.length; index++) {
		if (!platformOf(tokens[index])) {
			grouped.push(tokens[index]);
			continue;
		}
		const blocks = [];
		while (platformOf(tokens[index]) || (tokens[index]?.type === 'space' && platformOf(tokens[index + 1]))) {
			if (tokens[index].type === 'code') {
				blocks.push(tokens[index]);
			}
			index++;
		}
		index--;
		blocks.sort((a, b) => PLATFORMS.indexOf(platformOf(a)) - PLATFORMS.indexOf(platformOf(b)));
		const names = blocks.map(platformOf);
		if (new Set(names).size !== names.length) {
			throw new Error(`${file} shows ${names.join(', ')} in one set of tabs. Each platform comes once.`);
		}
		count++;
		const id = (name) => `platform-${count}-${name.toLowerCase()}`;
		const tabs = names.map((name, at) => `<button type="button" role="tab" id="${id(name)}" aria-controls="${id(name)}-panel" aria-selected="${at === 0}" data-platform="${name.toLowerCase()}">${name}</button>`);
		const panels = blocks.map((block, at) => `<div role="tabpanel" id="${id(names[at])}-panel" aria-labelledby="${id(names[at])}" data-platform="${names[at].toLowerCase()}">\n<p class="platforms__label">${names[at]}</p>\n${marked.parser([block])}</div>`);
		const html = `<div class="platforms" data-platforms="${names.map((name) => name.toLowerCase()).join(' ')}">\n<div role="tablist" aria-label="Platform" hidden>${tabs.join('')}</div>\n${panels.join('\n')}\n</div>\n`;
		grouped.push({ type: 'html', block: true, pre: false, raw: html, text: html });
	}
	grouped.links = tokens.links;
	return grouped;
}

const joined = (names) => (names.length > 1 ? `${names.slice(0, -1).join(', ')} and ${names.at(-1)}` : names[0]);

function slugger() {
	const seen = new Map();
	return (text) => {
		const slug = text.toLowerCase().trim().replace(/[^\p{L}\p{N}\s_-]/gu, '').replace(/\s/g, '-');
		const count = seen.get(slug) ?? 0;
		seen.set(slug, count + 1);
		return count > 0 ? `${slug}-${count}` : slug;
	};
}

function render(page) {
	const slug = slugger();
	const plain = new TextRenderer();
	const toc = [];
	let title = '';
	let section = '';
	let only = '';

	const marked = new Marked({
		gfm: true,
		extensions: [
			{
				name: 'platformOnly',
				level: 'block',
				start: (src) => src.match(/^::: /m)?.index,
				tokenizer(src) {
					if (!src.startsWith('::: ')) {
						return undefined;
					}
					const match = /^::: ([^\n]+)\n([\s\S]*?)\n:::[ \t]*(?:\n|$)/.exec(src);
					if (!match) {
						throw new Error(`${page.file} opens "${src.split('\n')[0]}" without a closing ":::" line.`);
					}
					const names = match[1].trim().split(/\s+/);
					const unknown = names.filter((name) => !PLATFORMS.includes(name));
					if (unknown.length > 0) {
						throw new Error(`${page.file} names "${unknown.join(' ')}" in a ::: block, which is not one of ${PLATFORMS.join(', ')}.`);
					}
					return { type: 'platformOnly', raw: match[0], names, tokens: this.lexer.blockTokens(match[2], []) };
				},
				renderer(token) {
					const outer = only;
					only = token.names.map((name) => name.toLowerCase()).join(' ');
					const html = this.parser.parse(token.tokens);
					const block = `<div class="platform-only" data-platforms="${only}">\n<p class="platform-only__label">${joined(token.names)}</p>\n${html}</div>\n`;
					only = outer;
					return block;
				},
			},
		],
		renderer: {
			heading({ tokens, depth }) {
				const html = this.parser.parseInline(tokens);
				const text = unescape(this.parser.parseInline(tokens, plain));
				if (depth === 1) {
					title = text;
					return `<h1>${html}</h1>\n`;
				}
				const id = slug(text);
				section = text;
				if (depth === 2) {
					toc.push({ id, html, only });
				}
				return `<h${depth} id="${id}"><a href="#${id}">${html}</a></h${depth}>\n`;
			},
			link({ href, tokens }) {
				return `<a href="${escape(resolve(href, 'html'))}">${this.parser.parseInline(tokens)}</a>`;
			},
			table(token) {
				const label = section ? `${section}, table` : 'Table';
				return `<div class="table" role="region" tabindex="0" aria-label="${escape(label)}">\n${Renderer.prototype.table.call(this, token)}</div>\n`;
			},
		},
	});

	const source = read(page.file);
	const content = marked.parser(platformTabs(marked.lexer(source), marked, page.file));
	const lead = marked.lexer(source).find((token) => token.type === 'paragraph');
	const description = lead.text.replace(/\[([^\]]+)\]\([^)]+\)/g, '$1').replace(/[`*]/g, '').replace(/\s+/g, ' ').trim();
	return { title, content, toc, description };
}

function nav(current, toc) {
	const items = pages.map((page) => {
		if (page !== current) {
			return `\t\t\t\t<li><a href="${page.path}">${page.label}</a></li>`;
		}
		const sections = toc.map(({ id, html, only }) => `\t\t\t\t\t\t<li${only ? ` data-platforms="${only}"` : ''}><a href="#${id}">${html}</a></li>`).join('\n');
		return `\t\t\t\t<li>\n\t\t\t\t\t<a href="${page.path}" aria-current="page">${page.label}</a>\n\t\t\t\t\t<ul class="docs-nav__toc">\n${sections}\n\t\t\t\t\t</ul>\n\t\t\t\t</li>`;
	});
	return `\t\t\t<ul class="docs-nav__pages">\n${items.join('\n')}\n\t\t\t</ul>`;
}

rmSync(join(ROOT, 'site/docs'), { recursive: true, force: true });

for (const page of pages) {
	const { title, content, toc, description } = render(page);
	const values = {
		title: escape(title),
		description: escape(description),
		canonical: `${SITE}${page.path}`,
		markdown: page.markdown,
		copy: page.copy,
		source: `${SOURCE}/${page.file}`,
		version,
		nav: nav(page, toc),
		content: content.trim(),
	};
	write(`site${page.path}index.html`, template.replace(/\{\{(\w+)\}\}/g, (match, key) => values[key] ?? match));
	write(`site${page.markdown}`, markdownFor(page));
	for (const platform of PLATFORMS) {
		write(`site/docs/${platform.toLowerCase()}/${page.copy}.md`, markdownFor(page, platform));
	}
}

const sentence = (text) => `${text.charAt(0).toUpperCase()}${text.slice(1)}`;
const sections = PLATFORMS.map((platform) => `## ${platform}\n\n${pages.map((page) => `- [${page.label}](${SITE}/docs/${platform.toLowerCase()}/${page.copy}.md): ${sentence(page.summary)}`).join('\n')}`);
const intro = 'Read the pages for the platform the site runs on. Each holds only what applies to that platform. The WordPress plugin ships the pages for every platform in its folder under `docs/`, for the version it runs, where text for some platforms only sits between a `::: Kirby` line and a `:::` line, and code is labelled with its platform. The Kirby plugin ships the Kirby pages in its own `docs/` folder.';
write('site/llms.txt', `# Silvertrail\n\n> ${SUMMARY}\n\n${intro}\n\n${sections.join('\n\n')}\n\n## Optional\n\n- [README](${SOURCE}/README.md): What Silvertrail does, how to install it and the honour licence.\n- [WordPress.org](https://wordpress.org/plugins/silvertrail/): The plugin's page and its changelog.\n`);

console.log(`Built ${pages.length} pages for Silvertrail ${version}.`);
