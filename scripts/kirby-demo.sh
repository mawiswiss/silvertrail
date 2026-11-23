#!/bin/bash
# Serves the Kirby demo from scripts/kirby-site.sh on http://127.0.0.1:8895, or on $PORT.
# 127.0.0.1 keeps its cookies apart from a WordPress site on localhost.
set -euo pipefail
cd "$(dirname "$0")/.."

scripts/kirby-site.sh
cd build/kirby-site
exec php -S "127.0.0.1:${PORT:-8895}" kirby/router.php
