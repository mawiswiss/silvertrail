// The setup is a plain script for the browser, so Node runs it the same way instead of importing it.
import { readFileSync } from 'node:fs';
import { runInThisContext } from 'node:vm';

export function load(file, data) {
	return runInThisContext(`(() => {\n${readFileSync(file, 'utf8')}\nreturn silvertrailSetup;\n})()`, { filename: String(file) })(data);
}
