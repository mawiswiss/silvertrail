#!/bin/bash
# Builds the Kirby plugin and serves it in Kirby's Plainkit on http://127.0.0.1:8895, or on $PORT.
# 127.0.0.1 keeps its cookies apart from a WordPress site on localhost.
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
rsync -a kirby/demo/content/ "$site/content/"
rm -rf "$site/site/cache" "$site/media"

cd "$site"
exec php -S "127.0.0.1:${PORT:-8895}" kirby/router.php
