# Services and groups

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

A service is anything the site loads from another server: a tracker, a chat widget, an embed. Silvertrail holds each one back until the visitor agrees to it. Every service belongs to a group, and the banner asks per group and per service.

## Register a service

Register services under `services` in the config:

```json
{
	"services": {
		"hubspot": {
			"group": "marketing",
			"name": "HubSpot",
			"provider": "HubSpot, Inc.",
			"purpose": "Tracks form conversions.",
			"privacy_url": "https://legal.hubspot.com/privacy-policy",
			"hosts": ["js.hs-scripts.com"]
		}
	}
}
```

| Key | Type | Default | What it does |
| --- | --- | --- | --- |
| `group` | string | none, required | The group the service belongs to. A service in a group that does not exist is skipped. |
| `name` | string | the ID | The name the banner shows. |
| `provider` | string | `''` | The company behind the service, with its address. |
| `purpose` | string | `''` | What the service does, in one sentence. |
| `privacy_url` | string | `''` | The provider's privacy policy. |
| `cookies` | string | `''` | The cookies it sets, as text. |
| `expiry` | string | `''` | How long they last, as text. |
| `hosts` | list | `[]` | Hosts, or host and path, such as `google.com/maps`. Embeds from them wait behind a placeholder, and the trail and the Leak check name requests to them. |
| `google` | list | `[]` | The Consent Mode types the service grants, such as `analytics_storage`. |
| `consent` | `'required'` or `'exempt'` | `'required'` | An exempt service never needs a decision. |
| `tag_id` | string | `''` | The ID of a tracker preset, such as `GTM-XXXXXXX`. |

A service ID starts with a lowercase letter or a digit and goes on with lowercase letters, digits, `-` and `_`. Registering the ID of a preset, or of a service already turned on, changes only the given fields.

A host matches itself and every subdomain, so `facebook.com` also covers `www.facebook.com`. A pattern with a path, such as `google.com/maps`, matches only URLs whose path starts with it. Silvertrail strips `https://`, `//` and `www.` from each pattern.

The config always holds a service with the ID `silvertrail` in the `essential` group. It lists Silvertrail's own cookie in the banner, and code cannot remove it.

Keep the config the same on every request, because Silvertrail asks every visitor again whenever the set of services changes. A banner opens only when at least one service outside the essential and in-place groups needs consent.

## Presets

Silvertrail ships eight presets. The tracker presets print the provider's official tag once their ID is set. The embed presets start switched on.

| ID | Group | ID format | Grants in Consent Mode |
| --- | --- | --- | --- |
| `google-tag-manager` | `marketing` | Container ID, `GTM-XXXXXXX` | `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage` |
| `google-analytics` | `statistics` | Measurement ID, `G-XXXXXXXXXX` | `analytics_storage` |
| `google-ads` | `marketing` | Conversion ID, `AW-123456789` | `ad_storage`, `ad_user_data`, `ad_personalization` |
| `linkedin-insight` | `marketing` | Partner ID, `123456` | none |
| `meta-pixel` | `marketing` | Pixel ID, `1234567890` | none |
| `youtube` | `external-media` | none | none |
| `vimeo` | `external-media` | none | none |
| `google-maps` | `external-media` | none | none |

Registering a preset's ID turns it on with its defaults, and only the given fields change:

```json
{
	"services": {
		"google-tag-manager": { "tag_id": "GTM-XXXXXXX" },
		"youtube": { "cookies": "VISITOR_INFO1_LIVE, YSC" }
	}
}
```

A tracker preset prints the provider's official tag, held back until consent, so the page needs no copy of its own, such as Google's gtag snippet.

`npx @mawiswiss/silvertrail validate` names such a copy and the config line that replaces it.

To remove a service, even one turned on elsewhere:

```json
{ "services": { "google-maps": false } }
```

## Groups

The groups are `essential`, `preferences`, `statistics`, `marketing` and `external-media`.

Add your own, or change one, under `groups` in the config:

```json
{
	"groups": {
		"support": { "name": "Support", "description": "Lets you chat with us on this page." }
	}
}
```

| Key | Type | Default | What it does |
| --- | --- | --- | --- |
| `name` | string | the ID | The name the banner shows. |
| `description` | string | `''` | One sentence under the name. |
| `locked` | bool | `false` | A locked group is always on. `essential` is always locked. |
| `in_place` | bool | `false` | Its services ask on their placeholder and never open the banner. `external-media` asks in place. |

| Group | Locked | Asks in place |
| --- | --- | --- |
| `essential` | yes | no |
| `preferences` | no | no |
| `statistics` | no | no |
| `marketing` | no | no |
| `external-media` | no | yes |

A group that asks in place suits embeds only. A service in it with a `tag_id` gets a warning, because the banner never prompts for it.

## The whole config

The config in the page's head is the whole config, so it has the last word itself, with `services`, `groups` and `google`.

Under `google`, `mode` is `basic` or `advanced`, and `url_passthrough` passes ad click IDs in links while ad cookies are denied:

```json
{ "google": { "mode": "advanced", "url_passthrough": true } }
```

Unknown keys, unknown Consent Mode types, a service in a group that does not exist and a tracker ID from code that does not fit its preset are each reported.

`npx @mawiswiss/silvertrail validate` lists them.

## Gate a script

Mark a script in the HTML, and the browser ignores it until the visitor agrees to its service:

```html
<script type="text/plain" data-silvertrail="hubspot" src="https://js.hs-scripts.com/123.js"></script>
```

Then Silvertrail swaps in a real script and keeps the order of inline and external scripts. A module keeps its type in `data-silvertrail-type`:

```html
<script type="text/plain" data-silvertrail="hubspot" data-silvertrail-type="module" src="/widget.js"></script>
```

A gated script that waits for `DOMContentLoaded` misses it, because the event has passed by the time the visitor agrees. Such a service starts only on the next page. The Leak check reports it.

## Embeds

Every `<iframe>` whose address matches a service's `hosts` waits in an empty `<template>` behind a placeholder, unless the service is essential. The placeholder asks for this once or for good, and opens no banner.

The page carries the placeholder itself, with the iframe inside its `<template>`, as [below](#the-markup-on-an-html-page).

### The placeholder's size

The placeholder takes the size of its iframe, so the page does not move when the embed loads.

No server reads the iframe, so the placeholder's `style` carries the size as `--silvertrail-embed-width`, `--silvertrail-embed-height` and `--silvertrail-embed-ratio`. Set them to the iframe's size when you copy a placeholder.

To give one service another default, set its properties in your stylesheet. A size the placeholder's own `style` names still wins.

```css
[data-silvertrail-embed="spotify"] {
	--silvertrail-embed-height: 152px;
	--silvertrail-embed-ratio: auto;
}
```

If the site's CSS resizes iframes, give `.silvertrail-embed` the same size in [your own stylesheet](styling.md#your-own-stylesheet), for example `.silvertrail-embed { width: 100%; min-height: 0; aspect-ratio: 16 / 9; }`. The placeholder never clips its text, so an embed shorter than the text and the button still gets a taller placeholder.

### More buttons on the placeholder

More buttons under the placeholder's own allow services for good or open the preferences.

Add the button to the placeholder's markup, as [Allow services from HTML](api.md#allow-services-from-html) shows.

A grant counts like "Always allow": it is recorded with the source `embed`, and the banner still asks about the rest.

## The markup on an HTML page

An HTML page has no server to print the banner and the placeholders, so the page carries the markup WordPress and Kirby print, and Silvertrail's script works on it. An agent usually writes it, and `npx @mawiswiss/silvertrail validate` tells it what is wrong. A PHP page is HTML in the end, so it works the same way.

| For | The page has |
| --- | --- |
| The banner | The `<dialog id="silvertrail-banner">` from `banner.en.html`, before `</body>`, with a switch for every service and group in the config and the texts in the page's language. Its privacy and imprint links point at the site's own pages, and a site without an imprint deletes that link. |
| A preset with a tag ID | Nothing more. The script adds the official tag, held back until consent. |
| Any other script | `type="text/plain"` and `data-silvertrail`, as in [Gate a script](#gate-a-script). |
| An embed | The placeholder from `embeds.en.html`, with the iframe inside its `<template>`. |
| The link to the preferences | `<a href="#silvertrail">Privacy settings</a>`, or the floating button from `reopen.en.html`. |
| Colours | The custom properties from [Style the banner](styling.md) in the site's CSS, and `data-silvertrail-appearance` on the banner and the placeholders. |

`npx @mawiswiss/silvertrail markup banner`, `embeds`, `reopen` and `head` print each part, and `--lang=de` prints it in German. The same files are in `reference/` of `silvertrail-web.zip`, and as Markdown in the Silvertrail skill, which coding agents install with `npx skills add mawiswiss/silvertrail`. Keep every `data-silvertrail-*` attribute, because the script finds the parts through them. The banner's markup is yours, so a change to the shared templates reaches a page only when its markup is copied again, and the check names what is missing.

Without the check, open the page, open the preferences and read the list under Loaded on this page, the Trail. It names every other site the page loaded from.

To read the visitor's choice, see the [API](api.md).
