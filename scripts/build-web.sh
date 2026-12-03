#!/bin/bash
# Builds the package for pages without a CMS into build/silvertrail-web: one silvertrail.js with core's data,
# the setup and the shared script, the stylesheet, the check on the shell, the reference markup and the schema.
set -euo pipefail
cd "$(dirname "$0")/.."

php scripts/build-web-data.php > /dev/null
out=build/silvertrail-web
rm -rf "$out"
mkdir -p "$out/bin" "$out/lib" "$out/reference" "$out/testing" "$out/assets"
{
	echo "/*! Silvertrail $(node -p "require('./web/package.json').version") | MIT | https://silvertrail.marcwieland.name */"
	echo "(() => {"
	printf 'const SILVERTRAIL_DATA = '
	node -e "process.stdout.write(JSON.stringify(JSON.parse(require('fs').readFileSync('build/web/data.json', 'utf8'))))"
	echo ";"
	cat web/src/setup.js web/src/browser.js
	echo "})();"
	cat assets/silvertrail.js
} > "$out/silvertrail.js"
cp assets/silvertrail.css assets/webmcp.js build/web/silvertrail.schema.json "$out/"
cp web/bin/silvertrail.mjs "$out/bin/"
cp web/src/setup.js web/src/load.mjs web/src/check.mjs build/web/data.json "$out/lib/"
php scripts/build-web-reference.php "$out/reference" --html > /dev/null
cp testing/expect-no-leaks.mjs "$out/testing/"
cp assets/scan-findings.js "$out/assets/"
cp web/package.json web/README.md web/LICENSE "$out/"
chmod +x "$out/bin/silvertrail.mjs"
node --check "$out/silvertrail.js"
echo "Built $out"
