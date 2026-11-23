#!/bin/bash
# Commits build/silvertrail-kirby to the Kirby plugin's own repository and tags it, so Packagist
# and Kirby's plugin directory see the release. Run scripts/build-kirby.sh first.
# Usage: scripts/publish-kirby.sh <version> <remote>. Pushes with the SSH key in $KIRBY_DEPLOY_KEY when set.
set -euo pipefail
cd "$(dirname "$0")/.."

version="$1"
remote="$2"
[ -f build/silvertrail-kirby/index.php ] || { echo "Run scripts/build-kirby.sh first." >&2; exit 1; }

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
if [ -n "${KIRBY_DEPLOY_KEY:-}" ]; then
	printf '%s\n' "$KIRBY_DEPLOY_KEY" > "$work/key"
	chmod 600 "$work/key"
	export GIT_SSH_COMMAND="ssh -i $work/key -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new"
fi

git clone --quiet "$remote" "$work/repo"
rsync -a --delete --exclude .git build/silvertrail-kirby/ "$work/repo/"
cd "$work/repo"
# The mirror holds build output, as the WordPress.org SVN does, so its commits carry no signature.
git add -A
git -c user.name='Silvertrail release' -c user.email='mail@marcwieland.name' -c commit.gpgsign=false \
	commit --quiet --allow-empty -m "chore(release): publish $version"
git -c tag.gpgsign=false tag "$version"
git push --quiet origin HEAD:main "refs/tags/$version"
echo "Published $version to $remote"
