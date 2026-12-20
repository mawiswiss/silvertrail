// Usage: node scripts/docs-platform.mjs Kirby build/silvertrail-kirby/docs, or import forPlatform() for a single page.
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

export const PLATFORMS = ['HTML', 'WordPress', 'Kirby'];
export const SITE = 'https://silvertrail.marcwieland.name';

function check(names, where) {
	const unknown = names.filter((name) => !PLATFORMS.includes(name));
	if (unknown.length > 0) {
		throw new Error(`${where} names "${unknown.join(' ')}", which is not one of ${PLATFORMS.join(', ')}.`);
	}
}

function closing(lines, from, pattern, where) {
	const at = lines.findIndex((line, index) => index > from && pattern.test(line));
	if (at === -1) {
		throw new Error(`${where} opens "${lines[from]}" without closing it.`);
	}
	return at;
}

export function forPlatform(markdown, platform, where = 'A page') {
	check([platform], where);
	const lines = markdown.split('\n');
	const out = [];
	for (let index = 0; index < lines.length; index++) {
		const line = lines[index];
		const block = /^::: (.+)$/.exec(line);
		if (block) {
			const names = block[1].trim().split(/\s+/);
			check(names, where);
			const end = closing(lines, index, /^:::\s*$/, where);
			if (names.includes(platform)) {
				out.push(forPlatform(lines.slice(index + 1, end).join('\n'), platform, where));
			}
			index = end;
			continue;
		}
		const fence = /^(```+)(.*)$/.exec(line);
		if (fence) {
			const end = closing(lines, index, new RegExp(`^${fence[1]}\\s*$`), where);
			const [language = '', name] = fence[2].trim().split(/\s+/);
			if (name !== undefined) {
				check([name], where);
			}
			if (name === undefined || name === platform) {
				out.push(`${fence[1]}${language}`, ...lines.slice(index + 1, end), fence[1]);
			}
			index = end;
			continue;
		}
		out.push(line);
	}
	return out.join('\n').replace(/\n{3,}/g, '\n\n');
}

export function note(platform, others) {
	return `This copy of Silvertrail's docs holds only what applies to ${platform}. ${others}`;
}

export function writeCopy(platform, out, rename = {}, transform = (page) => page) {
	const docs = join(dirname(fileURLToPath(import.meta.url)), '..', 'docs');
	const others = `The other platforms have their own, listed in ${SITE}/llms.txt.`;
	mkdirSync(out, { recursive: true });
	for (const file of readdirSync(docs).filter((name) => name.endsWith('.md'))) {
		let page = transform(forPlatform(readFileSync(join(docs, file), 'utf8'), platform, `docs/${file}`));
		for (const [from, to] of Object.entries(rename)) {
			page = page.replaceAll(`](${from})`, `](${to})`).replaceAll(`](${from}#`, `](${to}#`);
		}
		writeFileSync(join(out, rename[file] ?? file), page.replace(/^(# .+\n)/, `$1\n${note(platform, others)}\n`));
	}
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
	const [platform, out] = process.argv.slice(2);
	if (!PLATFORMS.includes(platform) || !out) {
		throw new Error(`Usage: node scripts/docs-platform.mjs <${PLATFORMS.join('|')}> <folder>`);
	}
	writeCopy(platform, out);
	console.log(`Wrote the ${platform} copy of the docs to ${out}.`);
}
