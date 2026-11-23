#!/bin/bash
# Builds the Kirby plugin and sets up Kirby's Plainkit in build/kirby-site with it and the demo pages.
# The first run installs Plainkit and copies kirby/demo/config.php, which later runs keep.
set -euo pipefail
cd "$(dirname "$0")/.."

scripts/build-kirby.sh
site=build/kirby-site
if [ ! -d "$site/kirby" ]; then
	composer create-project getkirby/plainkit:^5 "$site" --no-interaction --quiet
fi
mkdir -p "$site/site/plugins" "$site/site/config"
ln -sfn ../../../silvertrail-kirby "$site/site/plugins/silvertrail"
[ -f "$site/site/config/config.php" ] || cp kirby/demo/config.php "$site/site/config/config.php"
rsync -a kirby/demo/templates/ "$site/site/templates/"
rsync -a kirby/demo/blueprints/ "$site/site/blueprints/"
rsync -a kirby/demo/content/ "$site/content/"
rm -rf "$site/site/cache" "$site/media"
