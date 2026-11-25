#!/bin/bash
# Builds the Kirby plugin into build/silvertrail-kirby: the kirby/ files plus core, the frontend assets, the templates and the Kirby copy of the docs.
set -euo pipefail
cd "$(dirname "$0")/.."

out=build/silvertrail-kirby
rm -rf "$out"
mkdir -p "$out/core" "$out/assets" "$out/templates"
rsync -a --exclude tests --exclude demo --exclude playwright.config.js --exclude phpunit.xml.dist --exclude '.*' kirby/ "$out/"
rsync -a core/src core/translations core/LICENSE "$out/core/"
cp assets/silvertrail.js assets/silvertrail.css assets/webmcp.js assets/scan-findings.js assets/scan.js assets/admin.css "$out/assets/"
rsync -a testing/ "$out/testing/"
node scripts/docs-platform.mjs Kirby "$out/docs" > /dev/null
cp docs/LICENSE "$out/docs/"
cp templates/banner.php templates/embed.php templates/reopen-button.php "$out/templates/"
echo "Built $out"
