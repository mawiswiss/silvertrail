// Usage: node scripts/build-skill-docs.mjs [folder]. The plugin directory refuses any file named like AGENTS.md, in any case,
// and any step that installs a plugin or adds an MCP server it cannot review, so the docs mark those to leave out.
import { rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { writeCopy } from './docs-platform.mjs';

const out = process.argv[2] ?? join(dirname(fileURLToPath(import.meta.url)), '..', 'skills/silvertrail/docs');
rmSync(out, { recursive: true, force: true });
const leaveOut = (page) => page.replace(/^<!-- skill: leave out -->\n[\s\S]*?^<!-- skill: end -->\n\n?/gm, '').replace(/^<!-- skill: (?:leave out|end) -->$/m, (marker) => {
	throw new Error(`${marker} has no partner.`);
});
writeCopy('HTML', out, { 'agents.md': 'agent-guide.md' }, leaveOut);
console.log(`Wrote the HTML copy of the docs to ${out}.`);
