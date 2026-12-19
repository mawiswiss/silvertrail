// Usage: node scripts/build-skill-docs.mjs [folder]. The plugin directory refuses any file named like AGENTS.md, in any case.
import { rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { writeCopy } from './docs-platform.mjs';

const out = process.argv[2] ?? join(dirname(fileURLToPath(import.meta.url)), '..', 'skills/silvertrail/docs');
rmSync(out, { recursive: true, force: true });
writeCopy('HTML', out, { 'agents.md': 'agent-guide.md' });
console.log(`Wrote the HTML copy of the docs to ${out}.`);
