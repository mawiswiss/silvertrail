// A plain file server for the browser tests: the demo at /, the built package at /silvertrail/, and no PHP.
// /de/ serves the demo in German, and ?slow sends a page in two parts, split inside the video's <template>.
import { createServer } from 'node:http';
import { existsSync, readFileSync } from 'node:fs';
import { extname, join } from 'node:path';

const root = new URL('../../', import.meta.url).pathname;
const port = Number(process.env.PORT || 8899);
const TYPES = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.css': 'text/css', '.json': 'application/json' };

createServer((request, response) => {
	const url = new URL(request.url, `http://127.0.0.1:${port}`);
	let file;
	if (url.pathname.startsWith('/silvertrail/')) {
		file = join(root, 'build/silvertrail-web', url.pathname.slice('/silvertrail/'.length));
	} else if (url.pathname === '/' || url.pathname === '/de/') {
		file = join(root, 'web/demo/index.html');
	}
	if (!file || !existsSync(file)) {
		response.writeHead(404).end();
		return;
	}
	let body = readFileSync(file, 'utf8');
	if (url.pathname === '/de/') {
		body = body.replace('<html lang="en">', '<html lang="de">');
	}
	response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream', 'Cache-Control': 'no-store' });
	if (url.searchParams.has('slow')) {
		const split = body.indexOf('<template>') + '<template>'.length + 20;
		response.write(body.slice(0, split));
		setTimeout(() => response.end(body.slice(split)), 1500);
		return;
	}
	response.end(body);
}).listen(port, '127.0.0.1', () => console.log(`Serving the static demo on http://127.0.0.1:${port}`));
