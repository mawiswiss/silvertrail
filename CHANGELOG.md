# Changelog

Notable changes to Silvertrail on every platform, for developers and agents. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/).

## [1.6.1] - 2026-12-10

### Changed

- WordPress: tested up to WordPress 7.2.

## [1.6.0] - 2026-12-04

### Added

- Kirby: support for Kirby 6.
- HTML pages: the `validate` command, named as on WordPress and Kirby.
- Claude Code: the `silvertrail` plugin, installed with `/plugin install silvertrail --marketplace mawiswiss/silvertrail`.
- All: a guide to cookie consent on a landing page.
- All: a Context7 index of the docs, refreshed with every release.

### Changed

- Kirby: the Leak check page takes the Panel's look and theme.
- The WordPress zip on the GitHub release is now `silvertrail-wordpress.zip`.

### Deprecated

- HTML pages: `check`. Use `validate`, because 2.0 removes `check`.

### Fixed

- HTML pages: `validate` reports a missing folder instead of crashing.

## [1.5.1] - 2026-11-30

### Added

- HTML pages: first release on npm, as `@mawiswiss/silvertrail`, because npm refuses `silvertrail`.

## [1.5.0] - 2026-11-30

### Added

- Kirby: first release, the plugin `mawiswiss/silvertrail-kirby`, set up in `site/config/config.php` and a Panel tab.
- Kirby: the Leak check, consent records, WebMCP, the floating button and the `kirby silvertrail:*` commands, as on WordPress.
- HTML pages: first release, the package for pages without a CMS with `init`, `check` and `markup`, as a zip on the GitHub release.
- All: a JSON Schema for the config, `silvertrail.schema.json`.
- All: one documentation for every platform, with a Markdown copy per platform listed in `llms.txt`.

### Changed

- All: Silvertrail splits into a shared core, `core/`, and one adapter per platform, which implements the core's `Host` interface. WordPress keeps its behaviour.
- WordPress: requires PHP 8.2 or later.
- All: the core, the script, the stylesheet, the templates, the test helpers and the docs are MIT licensed. The WordPress plugin stays GPL-2.0-or-later.

## [1.4.1] - 2026-11-23

### Fixed

- WordPress: with the imprint set to none, the banner no longer links the current page as the imprint.

## [1.4.0] - 2026-11-23

### Added

- WordPress: the `silvertrail_embed_actions` filter adds buttons to every embed placeholder.
- WordPress: a click on an element with `data-silvertrail-grant` allows the services and groups it names.
- WordPress: `revoke()` withdraws consent, and `grant()` takes a group or a list.
- WordPress: `has()` and `silvertrail_has()` check a whole group, and `state()` and `silvertrail_state()` list which of its services the visitor allowed.
- WordPress: a recipe for buttons in the privacy policy that allow, withdraw or toggle a service.

### Changed

- WordPress: the embed placeholder takes the size of its embed.

### Fixed

- WordPress: the banner uses the full width on phones.
- WordPress: Save choices is a compact button.

## [1.3.0] - 2026-11-22

### Added

- WordPress: a Privacy settings item under Appearance › Menus.
- WordPress: a Silvertrail Menu Item block for the Navigation block.
- WordPress: a guide to the privacy and imprint pages a site needs.

### Changed

- WordPress: the block is called Silvertrail Link.

### Fixed

- WordPress: the bar's preferences dim the page.
- WordPress: themes no longer restyle the banner's buttons and checkboxes.
- WordPress: `silvertrail:before-prompt` also fires on a site whose services all ask in place.
- WordPress: the banner links the imprint only once its page is published.

## [1.2.1] - 2026-11-22

### Fixed

- WordPress: the centred banner always dims the page.

## [1.2.0] - 2026-11-21

### Added

- WordPress: each section of the settings links to its documentation.

### Changed

- WordPress: settings that code sets show a lock.
- WordPress: Save choices is a button, and buttons and links show a hover state.

### Fixed

- WordPress: links in the banner no longer take the theme's link styles.

## [1.1.1] - 2026-11-21

### Changed

- WordPress: the Plugins screen describes Silvertrail for developers and AI agents.

## [1.1.0] - 2026-11-18

### Added

- WordPress: a bar layout at the top or the bottom of the page.
- WordPress: the `require_choice` setting. By default only the centred banner requires a choice and dims the page.
- WordPress: `/.well-known/gpc.json`, and Global Privacy Control wins over a choice made without it.
- WordPress: WebMCP tools to answer the banner and check a site.
- WordPress: abilities to set Silvertrail up, from WordPress 6.9.
- WordPress: Write with AI for the custom styles, from WordPress 7.0.
- WordPress: every hook, setting and command documented in `docs/`.

### Changed

- WordPress: the settings have separate Design and Texts tabs.
- WordPress: the plugin is called Silvertrail Cookie Banner.

## [1.0.0] - 2026-11-16

### Added

- WordPress: the banner, with Accept all and Only essential side by side and a choice per group and service.
- WordPress: presets for Google Tag Manager, Google Analytics, Google Ads, the LinkedIn Insight Tag and the Meta Pixel.
- WordPress: YouTube, Vimeo and Google Maps embeds behind a placeholder.
- WordPress: marked and enqueued scripts held back until consent, behind any page cache.
- WordPress: Google Consent Mode v2 and the WP Consent API.
- WordPress: Global Privacy Control.
- WordPress: the Leak check, with a Playwright helper for CI.
- WordPress: `wp silvertrail services`, `settings` and `validate`.
- WordPress: colours from `theme.json`, and the `silvertrail_design` filter.
- WordPress: optional consent records without IP addresses.
- WordPress: a link, block, shortcode and floating button to reopen the preferences.

[1.6.1]: https://github.com/mawiswiss/silvertrail/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/mawiswiss/silvertrail/compare/1.5.1...1.6.0
[1.5.1]: https://github.com/mawiswiss/silvertrail/compare/1.5.0...1.5.1
[1.5.0]: https://github.com/mawiswiss/silvertrail/compare/1.4.1...1.5.0
[1.4.1]: https://github.com/mawiswiss/silvertrail/compare/1.4.0...1.4.1
[1.4.0]: https://github.com/mawiswiss/silvertrail/compare/1.3.0...1.4.0
[1.3.0]: https://github.com/mawiswiss/silvertrail/compare/1.2.1...1.3.0
[1.2.1]: https://github.com/mawiswiss/silvertrail/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/mawiswiss/silvertrail/compare/1.1.1...1.2.0
[1.1.1]: https://github.com/mawiswiss/silvertrail/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/mawiswiss/silvertrail/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/mawiswiss/silvertrail/releases/tag/1.0.0
