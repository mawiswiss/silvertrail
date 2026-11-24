# Kirby

Silvertrail also runs on Kirby 5, from the same core as the WordPress plugin. It holds back each script and embed of a known service until the visitor agrees, shows the same banner and passes the choice to Google Consent Mode and to the page's own code through `window.silvertrail`. Developers set it up in `site/config/config.php`, and editors make the remaining decisions in a Privacy tab in the Panel.

## Install

Download `silvertrail-kirby.zip` from a `kirby-` release on [GitHub](https://github.com/mawiswiss/silvertrail/releases) and unpack it to `site/plugins`, or install it with Composer or as a Git submodule:

```bash
composer require mawiswiss/silvertrail-kirby
```

```bash
git submodule add https://github.com/mawiswiss/silvertrail-kirby.git site/plugins/silvertrail
```

YouTube, Vimeo and Google Maps embeds are blocked from then on, on every HTML page. A page with an `<html>` or `<body>` tag also gets the banner, the script and the stylesheet, while a fragment without them, such as a partial that a script loads, only has its scripts and embeds held back. Silvertrail adds everything after the template renders, so the template needs no change.

## The Panel tab

Add the tab to `site/blueprints/site.yml`:

```yaml
tabs:
  content:
    sections:
      pages:
        type: pages
  silvertrail:
    extends: silvertrail/tab
```

The tab holds the decisions, in five sections that each start with a short introduction:

- **Banner:** whether Silvertrail runs, light or dark, the layout, whether a visitor must choose first, the floating button, and the privacy and imprint pages.
- **Trackers:** one field per tracker preset. Its ID turns the tracker on, and an empty field leaves it off.
- **Embeds:** a switch each for YouTube, Vimeo and Google Maps, on until an editor turns it off. A service the config adds to their group, External media, is listed with them and locked.
- **Consent:** the revision with **Ask everyone again**, how long a choice lasts, Global Privacy Control, the trail, consent records and WebMCP.
- **Texts:** every text of the banner, in each language.

A field left empty keeps its default, which its help names. No field shows or hides another, so nothing moves while an editor works. A setting the config sets shows the value from code and is locked, because the config wins. Saving the tab keeps what the Panel had stored for it, so that returns once the config lets go. Cards at the top count the services, say whether and how the banner shows, count the mistakes in the config and link to the Leak check. The side column lists those mistakes, the services by group and the honour licence.

Kirby empties its page cache when the tab is saved, so the next visitor gets the change.

## Configure in code

Everything in code goes under `mawiswiss.silvertrail`:

```php
return [
	'mawiswiss.silvertrail' => [
		'privacy'  => 'privacy',
		'imprint'  => 'imprint',
		'services' => [
			'google-analytics' => ['tag_id' => 'G-XXXXXXXXXX'],
			'hubspot'          => [
				'group'       => 'marketing',
				'name'        => 'HubSpot',
				'provider'    => 'HubSpot, Inc.',
				'purpose'     => 'Tracks form conversions.',
				'privacy_url' => 'https://legal.hubspot.com/privacy-policy',
				'hosts'       => ['js.hs-scripts.com'],
			],
		],
	],
];
```

| Option | Default | What it does |
| --- | --- | --- |
| `services` | `[]` | Services by ID, with the keys from [Services and groups](services.md#register-a-service). A preset ID turns the preset on, so `'google-analytics' => ['tag_id' => '…']` prints Google's tag. `handles` has no meaning in Kirby. |
| `groups` | `[]` | Groups by ID, with the keys from [Services and groups](services.md). |
| `revision` | `0` | The lowest consent revision. Silvertrail counts the revision itself, so set this only when `data_root` was lost, to the last revision the Panel showed. |
| `privacy` | `''` | The privacy policy, as a page ID or a URL. The banner links to it, and Silvertrail's own service names it. Without it, the page picked in the Panel counts. |
| `imprint` | `''` | The imprint, as a page ID or a URL. Without it, the page picked in the Panel counts. |
| `locale` | `'en'` | The language of a site without Kirby languages. A multi-language site uses the current language. |
| `gpc_since` | none | The date Global Privacy Control applies from, as `YYYY-MM-DD`, for `/.well-known/gpc.json`. |
| `data_root` | `site/logs/silvertrail` | The folder that keeps the consent records and the revision counter. Keep it across deploys. |
| `design` | `[]` | The site's design tokens by name, as theme.json gives them in WordPress, such as `['background' => '#101820', 'text' => '#f5f5f5', 'accent' => '#ffcc00']`. The [token names](styling.md) are the same. |

These settings work as in WordPress, under the same names: `enabled`, `layout`, `bar_position`, `require_choice`, `appearance` (`light` or `dark`, anything else follows the `design` option's background), `texts`, `load_css`, `expiry_months`, `gpc`, `trail`, `floating_button`, `floating_position`, `records`, `retention_days`, `webmcp` and `webmcp_tokens`. [Settings](settings.md) describes them. `texts` is keyed by language code, such as `de`. An empty text keeps the default, and `kirby silvertrail:validate` names a key that is not a Silvertrail text.

When services are added or removed, Silvertrail raises the revision by itself and every visitor decides again, as in WordPress. **Ask everyone again** in the Panel, or `kirby silvertrail:ask-again`, raises it by hand, for example after changing what a service does, and empties the page cache. After a deploy that changes the services, empty the page cache yourself, because a cached page carries the old revision.

## Scripts and embeds

After a page renders, Silvertrail goes through its `<script>` and `<iframe>` tags:

- A script whose `src` matches a service's `hosts` gets `type="text/plain"` and waits for consent.
- A script with `data-silvertrail="service-id"` waits for that service, inline code included. Write it like this for code that calls a tracker:

```html
<script data-silvertrail="hubspot">_hsq.push(['trackPageView']);</script>
```

- An iframe whose `src` matches a service's `hosts` goes into a placeholder, as in WordPress. Kirby's `(video:)` tag is covered too.

Scripts of essential and exempt services, and scripts with another type, such as JSON-LD, stay as they are. Kirby's page cache keeps the finished page, so a cached page waits for consent too. Empty it after updating Silvertrail, because a cached page still links to the old script, which Kirby no longer serves. The banner and the scripts are the same as in WordPress, so [the JavaScript API](api.md) and [Google Consent Mode](consent-signals.md) work unchanged.

## Reopen the settings

Put the snippet in the footer:

```php
<?php snippet('silvertrail/reopen') ?>
<?php snippet('silvertrail/reopen', ['text' => 'Cookie settings']) ?>
```

Any link to `#silvertrail` works as well. The floating button, set with `floating_button` in code or in the Panel, is the way back on a site without such a link. The `silvertrail.reopenIcon` hook replaces its icon with inline SVG or an `<img>`, and other markup is stripped.

## In PHP

`silvertrail()->has('youtube')` says whether the visitor allowed a service, or every service of a group. `silvertrail()->state('statistics')` returns the status and the services on each side, as `silvertrail_state()` does in WordPress. Both read the cookie, so Kirby renders a page that calls them anew for every visitor who has made a choice.

## Hooks

Silvertrail's filters are Kirby hooks. Each one gets the value under the name shown and returns it:

| Hook | Argument | WordPress filter |
| --- | --- | --- |
| `silvertrail.settings` | `$settings` | `silvertrail_settings` |
| `silvertrail.config` | `$config` | `silvertrail_config` |
| `silvertrail.texts` | `$texts` | `silvertrail_texts` |
| `silvertrail.translation` | `$translation`, `$locale` | `silvertrail_translation` |
| `silvertrail.embedActions` | `$actions`, `$service` | `silvertrail_embed_actions` |
| `silvertrail.reopenIcon` | `$icon` | `silvertrail_reopen_icon` |
| `silvertrail.design` | `$design`, `$mode` | `silvertrail_design` |

```php
'hooks' => [
	'silvertrail.embedActions' => function (array $actions, string $service) {
		$actions[] = ['label' => 'Allow all media', 'grant' => ['external-media']];
		return $actions;
	},
],
```

`silvertrail.register` runs once the config's services are in, for a plugin that registers its own with `Silvertrail\Core\Config::register_service()`.

## Change the look and the texts

The stylesheet uses the same custom properties as in WordPress, listed in [Styling](styling.md). The `design` option sets them as a theme does in WordPress. A dark background makes the banner dark, and Silvertrail picks a readable text colour for an accent without one. When `appearance` is set against the option's background, Silvertrail puts the option's lightest or darkest colour behind and swaps the accent with its text when the buttons would be hard to see. The `silvertrail.design` hook changes the result, as the design filter does in WordPress. The site's own CSS can set them too, or `site/silvertrail/silvertrail.css`, which Silvertrail prints after its own styles, so a rule with the same selector wins. With `load_css` off, that file is the whole stylesheet. `kirby silvertrail:styling-brief` prints a brief for an AI to write the file, with this site's layout, tokens and current file. Add what you want at its end. To change the markup, copy `templates/banner.php`, `templates/embed.php` or `templates/reopen-button.php` from the plugin to `site/silvertrail/` and keep every `data-silvertrail-*` attribute.

The banner speaks English and German. For another language, or other words, put a translation into `site/silvertrail/texts-{language}.json` or `site/silvertrail/texts.json`, with the keys from [Texts](texts.md).

## Consent records

With `records` on, in code or in the Panel, every decision is posted to `/silvertrail/record` and kept as one line of JSON in `site/logs/silvertrail/records.jsonl`, with the columns [Records](records.md#what-is-stored) describes: a random consent ID, the revision, the choices, where the choice was made and the time. No IP address and no browser details. Records older than `retention_days` go once a day as new ones come in.

Kirby's `.htaccess` keeps the `site` folder private. On nginx, deny it as [Kirby's nginx guide](https://getkirby.com/docs/cookbook/setup/nginx) shows, or set `data_root` to a folder outside the web root. The Panel's system view warns when the site folder is public. PHP's built-in server, which `kirby/router.php` drives for local development, serves it anyway.

The `silvertrail.recorded` hook gets each decision as `$record`, also with records off, for a site that keeps them in its own system. The data comes from the browser unverified.

## Leak check

A Panel user runs the Leak check at `/silvertrail/leak-check`, which the Privacy tab links to. It is the check [Leak check](leak-check.md) describes for the WordPress admin: it opens each page in a frame as a first-time visitor, declines, agrees to each service on its own and loads the page again, then says what to do about each finding. It scans as if Silvertrail were on, also while `enabled` is off, and its choices are not recorded. Anyone without Panel access is sent to the Panel's login.

The plugin also ships the same Playwright helpers as the WordPress plugin, so a CI suite can check that nothing loads before consent. Import them from the plugin folder, as [Leak check](leak-check.md#in-ci) describes:

```js
import { expectConsentWorks } from '../site/plugins/silvertrail/testing/expect-no-leaks.mjs';
```

`kirby silvertrail:html-check` renders the home page and the listed pages, or the page IDs it gets separated by commas, and lists what their HTML loads from other hosts before consent: scripts, frames, styles, fonts, images and media, each with the service it belongs to. `--url` names the site's address when the config has no `url`, so the command can tell the site's own files apart. It runs no JavaScript, so a clean result says nothing about what scripts load once they run. The Playwright helpers see that.

## On the shell

With [Kirby CLI](https://github.com/getkirby/cli) installed:

| Command | What it does |
| --- | --- |
| `kirby silvertrail:validate` | Lists what the config gets wrong, or says it is fine. |
| `kirby silvertrail:services` | Lists the services with their group, consent and hosts. |
| `kirby silvertrail:settings` | Lists every setting with its value and its source: `code`, `panel` or `default`. |
| `kirby silvertrail:ask-again` | Asks every visitor again on their next page view, prints the new revision and empties the page cache. |
| `kirby silvertrail:styling-brief` | Prints a brief for an AI to write `site/silvertrail/silvertrail.css`. |
| `kirby silvertrail:html-check` | Lists what the HTML of each page loads from other hosts before consent, without running JavaScript. |
| `kirby silvertrail:records export --file=records.csv` | Exports the consent records as CSV, to the standard output without `--file`. |
| `kirby silvertrail:records prune` | Drops the records past `retention_days` at once. |

## What the Kirby plugin leaves out

Write with AI is WordPress only, because Kirby has no AI client of its own. `kirby silvertrail:styling-brief` hands the same brief to an agent. Kirby has no theme.json, so the `design` option takes its place. The WP Consent API exists only in WordPress.

## Free, with an honour licence

Silvertrail is free. When you are paid to put it on a client's site, consider supporting its development with a site licence at https://marcwieland.name/support/.
