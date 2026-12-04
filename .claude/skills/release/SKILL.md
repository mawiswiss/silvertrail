---
name: release
description: Cut a Silvertrail release. Picks the version from the commits, drafts the WordPress, Kirby and developer changelogs and the GitHub release text, bumps every version field, commits, and publishes the GitHub release once the user says so. Use when asked to release, cut or publish a version, bump the version, or write release notes or a changelog for Silvertrail.
---

# Release

WordPress, Kirby, the package for HTML pages and the Claude Code plugin share one version. Publishing the GitHub release runs `release.yml`, which checks the version fields, builds and deploys every platform, and `context7.yml` and `site.yml`. AGENTS.md's Releasing section says what each deploy needs.

## 1. Check the start

- On `main`, with a clean tree, and `git fetch` shows `main` level with `origin/main`. Otherwise stop and say why.
- The last release is the first line of `gh release list --limit 1`. Tags carry no `v`, as in `1.5.1`.
- Read the changes: `git log <last>..HEAD --format='%h %s%n%b'`.

## 2. Pick the version

- A `!` or a `BREAKING CHANGE:` footer raises the major, any `feat` the minor, anything else the patch.
- When the user names a version lower than the commits call for, say so before going on.

## 3. Sort every commit

Each platform reads its own changelog, so a change lands only where its users get it:

| Scope | readme.txt (WordPress.org) | `kirby/CHANGELOG.md` (Kirby repository) | `CHANGELOG.md` and the GitHub release |
| --- | --- | --- | --- |
| `wordpress` | yes | no | yes |
| `kirby` | no | yes | yes |
| `web`, `agents` | no | no | yes |
| any other part, such as `banner`, `core` or `docs` | yes | yes | yes |
| `site`, `ci`, `release`, and `test`, `refactor`, `style` and `chore` of any scope | no | no | no |

AGENTS.md sets these scopes. An older commit with another scope, such as `admin` or `i18n`, and a commit whose scope does not match its diff, go by the diff: what changes for which platform's users.

Keep what a person or an agent using one of the products notices. A `docs` commit counts when it adds a page or a guide. A `ci` or `chore` commit counts only when users get something from it, such as Context7 refreshing the docs agents read. A `refactor` counts for `CHANGELOG.md` when it changes what developers build on, such as the split into a shared core and one adapter per platform. A platform's first release, and its first release on a registry such as npm or Packagist, say so. A deprecation names what to use instead and until which version the old name works.

## 4. Draft the four texts

Write British English, one sentence per point, no em-dashes. No text claims or implies that Silvertrail makes a site legally compliant.

**readme.txt** and **`kirby/CHANGELOG.md`** each get a new entry at the top, `== Changelog ==` in readme.txt, and only the changes of their row above. Neither names the other platform. When nothing changes for one, its entry says so in one bullet, such as "* Changed: nothing for WordPress. This version follows the shared release number." Create `kirby/CHANGELOG.md` with a `# Changelog` heading the first time.

```text
= X.Y.Z =

* New: …
* Changed: …
* Fixed: …
* Docs: …
```

```markdown
## X.Y.Z

- New: …
- Changed: …
- Fixed: …
- Docs: …
```

Keep that order and drop empty kinds.

**`CHANGELOG.md`** is for developers and agents and follows Keep a Changelog. It gets a new section at the top, `## [X.Y.Z] - YYYY-MM-DD`, with the subsections `Added`, `Changed`, `Deprecated`, `Removed`, `Fixed` and `Security`, empty ones dropped, and a compare link at the bottom of the file, `[X.Y.Z]: https://github.com/mawiswiss/silvertrail/compare/<last>...X.Y.Z`. Every change of the last column that users notice gets one short line that starts with its platform: `WordPress:`, `Kirby:`, `HTML pages:`, `Claude Code:` or `All:`. Name the command, option or hook in backticks, leave out how the code does it, and say what to do for a deprecation or a breaking change. Put the date of the release commit, and change it if publishing falls on a later day.

**The GitHub release** is named `X.Y.Z`, covers every platform and is for people. Write its body to `build/release-notes-X.Y.Z.md`. It opens with one sentence on what matters most, then one bullet per platform in this order: **WordPress**, **Kirby**, **HTML pages**, **Claude Code**, **Docs**. Leave out a platform without changes, but WordPress always stays, with "works as before" if nothing changed. Put commands in backticks, and give the install command for anything new. A breaking change or a deprecation ends the body with what to do. Read the last release, `gh release view <last>`, for the tone.

## 5. Pitch, and wait

Show the version, the four texts, and the commits left out with one reason each. Change the texts until the user approves them. Nothing is written to the repository before that.

## 6. Bump and commit

Set the version in all six fields, which `release.yml` checks against the tag:

| File | Field |
| --- | --- |
| `silvertrail.php` | ` * Version:` and `const SILVERTRAIL_VERSION` |
| `readme.txt` | `Stable tag:` |
| `kirby/composer.json` | `"version"` |
| `web/package.json` | `"version"` |
| `skills/.claude-plugin/plugin.json` | `"version"` |

Add the approved entries to readme.txt, `kirby/CHANGELOG.md` and `CHANGELOG.md`. Then run the same check as the workflow:

```bash
v=X.Y.Z
grep -Eq "^ \* Version: +$v\$" silvertrail.php && grep -Eq "^const SILVERTRAIL_VERSION += '$v';" silvertrail.php && grep -Eq "^Stable tag: $v\$" readme.txt && grep -Eq "^    \"version\": \"$v\",$" kirby/composer.json && grep -Eq "^\s\"version\": \"$v\",$" web/package.json && grep -Eq "^\s\"version\": \"$v\",$" skills/.claude-plugin/plugin.json && echo "all six match"
```

`git grep -n '<last>'` then finds the old version only in the changelog and in dependency lock entries.

Compare `Tested up to:` in readme.txt with the current WordPress release from `https://api.wordpress.org/core/version-check/1.7/`. If WordPress is a major or minor version ahead, tell the user, and change the line only on their word.

Run every check in AGENTS.md's Quality Assurance section, for all platforms, because the release builds them all. Then commit with the `commit` skill, signed and without a body: `chore(release): set the version to X.Y.Z`.

## 7. Publish, on the user's word only

Publishing deploys to WordPress.org, the Kirby repository and Packagist, npm and the website. None of these takes a version back, and npm never accepts the same version twice. Ask once and name them all. Then:

```bash
git push origin main
gh release create X.Y.Z --target "$(git rev-parse HEAD)" --title X.Y.Z --notes-file build/release-notes-X.Y.Z.md
```

The release creates the tag on that commit.

## 8. Check the deploy

Find the run with `gh run list --workflow release.yml --limit 1` and follow it in the background with `gh run watch <id> --exit-status`. Report the release URL and each job's result, and check that the new version arrived:

```bash
npm view @mawiswiss/silvertrail version
gh api repos/mawiswiss/silvertrail-kirby/tags --jq '.[0].name'
curl -s https://api.wordpress.org/plugins/info/1.2/?action=plugin_information\&slug=silvertrail | grep -o '"version":"[^"]*"'
```

A deploy whose repository variable is off, such as `WPORG_DEPLOY`, skips its step. Say which ones did. When a job fails, show its error. Never delete, edit or re-create a published release or tag without the user's word.
