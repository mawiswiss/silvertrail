#!/bin/bash
# Builds the Kirby plugin and sets up Kirby's Plainkit with it and the demo pages, in build/kirby-site-6 or,
# with KIRBY=5, in build/kirby-site-5. build/kirby-site links to the one in use.
# The first run per version installs Plainkit and copies kirby/demo/config.php, which later runs keep.
set -euo pipefail
cd "$(dirname "$0")/.."

kirby=${KIRBY:-6}
scripts/build-kirby.sh
if [ -d build/kirby-site ] && [ ! -L build/kirby-site ]; then
	installed=$(php -r 'echo explode(".", json_decode(file_get_contents("build/kirby-site/kirby/composer.json"))->version)[0];')
	mv build/kirby-site "build/kirby-site-$installed"
fi
site=build/kirby-site-$kirby
if [ ! -d "$site/kirby" ]; then
	composer create-project "getkirby/plainkit:^$kirby" "$site" --no-interaction --quiet
fi
ln -sfn "kirby-site-$kirby" build/kirby-site
mkdir -p "$site/site/plugins" "$site/site/config"
ln -sfn ../../../silvertrail-kirby "$site/site/plugins/silvertrail"
[ -f "$site/site/config/config.php" ] || cp kirby/demo/config.php "$site/site/config/config.php"
rsync -a kirby/demo/templates/ "$site/site/templates/"
rsync -a kirby/demo/blueprints/ "$site/site/blueprints/"
rsync -a kirby/demo/content/ "$site/content/"
rm -rf "$site/site/cache" "$site/media"
