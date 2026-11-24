# Pages without a CMS

Silvertrail runs on static HTML and simple PHP pages too, with the same script, banner and rules as in WordPress. There is no build step and no server code. Each page carries the markup WordPress would print, and Silvertrail's script works on it in the browser. An AI agent usually writes that markup, and `npx silvertrail check` tells it what is wrong. A PHP page is HTML in the end, so it works the same way.

## By hand

1. Download `silvertrail-web.zip` from a `web-` release on [GitHub](https://github.com/mawiswiss/silvertrail/releases), or run `npx silvertrail init` in the site's folder.
2. Copy `silvertrail.js`, `silvertrail.css` and `webmcp.js` to a `silvertrail/` folder of the site.
3. Put [the head block](#the-head-block) first in each page's `<head>`, with your services in the config.
4. Paste the banner from `reference/banner.en.html` before `</body>`, and delete the services the page does not use. Put each embed in its placeholder from `reference/embeds.en.html`, and give each script from another site `type="text/plain"` and `data-silvertrail`, as below.
5. Open the page, open the privacy settings and read the list under Loaded on this page, the Trail. It names every other site the page loaded from.

The `reference/` files are in the zip, and in German as `*.de.html`.

## With an agent

Coding agents that read skills install the Silvertrail skill, which knows this setup and holds the reference markup:

```sh
npx skills add mawiswiss/silvertrail
```

`npx silvertrail init` also adds a few lines to the project's `AGENTS.md`, so a later session keeps to the markup and runs the check after each change. `--no-agents` leaves that file alone. An agent without the skill prints the markup with `npx silvertrail markup`.

## The head block

```html
<link rel="stylesheet" href="/silvertrail/silvertrail.css">
<script type="application/json" id="silvertrail-config">
{ "services": { "google-analytics": { "tag_id": "G-XXXXXXXXXX" } }, "privacy": "/privacy.html" }
</script>
<script src="/silvertrail/silvertrail.js"></script>
```

The script tag has no `defer` and no `async`, and no other script comes before it. It then sets Google Consent Mode's defaults before any Google tag, and `window.silvertrail` exists for every later script. The config comes right before it, because the script reads it while it runs. A returning visitor who allowed an embed sees the embed without its placeholder first.

## The config

The config is JSON, under the names WordPress and Kirby use. `silvertrail.schema.json` in the package describes it for an editor or an agent.

| Key | Default | What it does |
| --- | --- | --- |
| `services` | `{}` | Services by ID, with the keys from [Services and groups](services.md#register-a-service). A preset ID turns the preset on, so `"google-analytics": { "tag_id": "…" }` adds Google's tag. YouTube, Vimeo and Google Maps are on by default, and `false` turns one off, as in `"vimeo": false`. `handles` has no meaning here. |
| `groups` | `{}` | Groups by ID, with the keys from [Services and groups](services.md). |
| `google` | `{}` | Google Consent Mode: `mode` (`basic` or `advanced`) and `url_passthrough`, as the config filter sets them in WordPress. |
| `texts` | `{}` | The script's texts by language code, such as `de`. The banner's texts are in its markup. |
| `privacy` | `""` | The privacy policy's URL, for Silvertrail's own service. The banner links the privacy policy and the imprint in its markup. |
| `locale` | `"en"` | The language when the page's `<html lang>` names none. |
| `revision` | `1` | Raise it to ask every visitor again, for example after changing what a service does. |
| `path` | `"/"` | The path of the consent cookie, for a site in a subfolder. |
| `record` | `""` | A URL of your own that receives each decision, as the [records](records.md) endpoint does in WordPress. |

The settings from [Settings](settings.md) work under the same names: `enabled`, `layout`, `require_choice`, `expiry_months`, `gpc` and `webmcp` change what the script does. `bar_position`, `appearance`, `trail`, `floating_button` and `floating_position` are in the markup, and the check compares the banner with `layout` and `bar_position`. `records` sends a random consent ID to `record`. `retention_days` and `webmcp_tokens` have no effect here, and `load_css` and `imprint_page` are not part of this config, because the page links its own stylesheet and imprint. For WebMCP, add the trial token's `<meta http-equiv="origin-trial">` to the head yourself.

## The markup

| For | The page has |
| --- | --- |
| The banner | The `<dialog id="silvertrail-banner">` from `banner.en.html`, with a switch for every service and group in the config, and the texts in the page's language. Its privacy and imprint links point at the site's own pages, and a site without an imprint deletes that link. |
| A preset with a tag ID | Nothing more. The script adds the official tag, held back until consent, so the page keeps no copy of its own, such as Google's gtag snippet. |
| Any other script | `<script type="text/plain" data-silvertrail="hubspot" src="…">`, as in [Services and groups](services.md). |
| An embed | The placeholder from `embeds.en.html`, with the iframe inside its `<template>`. |
| The link to the settings | `<a href="#silvertrail">Privacy settings</a>`, or the floating button from `reopen.en.html`. |
| Colours | The custom properties from [Style the banner](styling.md) in the site's CSS, and `data-silvertrail-appearance` on the banner and the placeholders. |

Keep every `data-silvertrail-*` attribute. The [JavaScript API](api.md#javascript) and the [events](api.md#events) are the same as in WordPress.

## Asking again

WordPress keeps a counter that rises when the services change. A page without a server cannot, so the script sends a short hash of the services that need consent, and the cookie keeps it. When a service is added or removed, the hash changes and every visitor decides again. A page from a cache that still carries the old services asks once more. `revision` raises the number by hand, for a change the services do not show.

## The check

```sh
npx silvertrail check
```

It reads every HTML file in the folder, makes no request, and exits with 1 when it finds an issue:

- a script, iframe, stylesheet, font or image from another site that loads before consent, with the markup that holds it back, also on a page without the head block. For a preset's own tag, such as Google's gtag snippet, it names the config line that replaces it;
- a mistake in the config, in the words WordPress uses;
- a page without the head block, a `silvertrail.js` that is deferred, not first or not in the site, and a config after the script;
- a banner without a switch for a service, with one for a service the config lacks, or without one of its buttons.

It warns when nothing opens the settings, when a held-back script waits for an unknown service or loads a tag the config's `tag_id` already adds, when the banner links a page the site does not have, such as an imprint, when the config names no privacy page, and when pages carry different configs. `--host=example.com` counts that host as the site's own, and `--json` prints the findings for a script.

`--browser` also opens the pages in the project's own Playwright and runs the [Leak check](leak-check.md)'s scenarios: a first visit, declining, agreeing, a reload and each service on its own. Every request to another site is recorded and refused, so a test run sends nothing out. It sees the requests the page makes itself, not those a refused script would have made.

## Commands

| Command | What it does |
| --- | --- |
| `npx silvertrail init` | Copies `silvertrail.js`, `silvertrail.css` and `webmcp.js` to `silvertrail/`, writes `.well-known/gpc.json` and adds the lines to `AGENTS.md`. |
| `npx silvertrail update` | Copies the three files again, from the version `npx` runs. |
| `npx silvertrail check` | Lists the issues and warnings, as above. |
| `npx silvertrail markup` | Prints `head`, `banner`, `embeds` or `reopen`, in German with `--lang=de`. |

## What it leaves out

Consent records are kept only by an endpoint of your own in `record`. There are no hooks, no admin, no Write with AI and no WP Consent API. The banner's markup and its texts are yours, so a change to the shared templates reaches a page only when its markup is copied again, and the check names what is missing.

## Free, with an honour licence

Silvertrail is free. When you are paid to put it on a client's site, consider supporting its development with a site licence at https://marcwieland.name/support/. `init` and a clean check print the same sentence once.
