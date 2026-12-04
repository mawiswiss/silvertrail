# Services and groups

A service is anything the site loads from another server: a tracker, a chat widget, an embed. Silvertrail holds each one back until the visitor agrees to it. Every service belongs to a group, and the banner asks per group and per service.

## Register a service

::: WordPress
Register services on the `silvertrail_register` action, in a small plugin or the theme:
:::

::: Kirby HTML
Register services under `services` in the config:
:::

```php WordPress
add_action( 'silvertrail_register', function () {
	silvertrail_register_service( 'hubspot', [
		'group'       => 'marketing',
		'name'        => 'HubSpot',
		'provider'    => 'HubSpot, Inc.',
		'purpose'     => 'Tracks form conversions.',
		'privacy_url' => 'https://legal.hubspot.com/privacy-policy',
		'hosts'       => [ 'js.hs-scripts.com' ],
		'handles'     => [ 'hubspot-tracking' ],
	] );
} );
```

```php Kirby
'mawiswiss.silvertrail' => [
	'services' => [
		'hubspot' => [
			'group'       => 'marketing',
			'name'        => 'HubSpot',
			'provider'    => 'HubSpot, Inc.',
			'purpose'     => 'Tracks form conversions.',
			'privacy_url' => 'https://legal.hubspot.com/privacy-policy',
			'hosts'       => ['js.hs-scripts.com'],
		],
	],
],
```

```json HTML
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

::: WordPress
A service also takes `handles`, a list of script handles that WordPress holds back until consent, with their before and after code, as [Gate a script](#gate-a-script) shows.
:::

::: Kirby
Scripts from a service's `hosts` wait too.
:::

A service ID starts with a lowercase letter or a digit and goes on with lowercase letters, digits, `-` and `_`. Registering the ID of a preset, or of a service already turned on, changes only the given fields.

::: WordPress
Registering the same ID twice keeps only the second call.
:::

A host matches itself and every subdomain, so `facebook.com` also covers `www.facebook.com`. A pattern with a path, such as `google.com/maps`, matches only URLs whose path starts with it. Silvertrail strips `https://`, `//` and `www.` from each pattern.

The config always holds a service with the ID `silvertrail` in the `essential` group. It lists Silvertrail's own cookie in the banner, and code cannot remove it.

Keep the config the same on every request, because Silvertrail asks every visitor again whenever the set of services changes. A banner opens only when at least one service outside the essential and in-place groups needs consent.

::: WordPress
Services that flip back and forth within a minute trigger a `_doing_it_wrong` notice, because they would ask on every page.
:::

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

```php WordPress
add_action( 'silvertrail_register', function () {
	silvertrail_register_service( 'google-tag-manager', [ 'tag_id' => 'GTM-XXXXXXX' ] );
	silvertrail_register_service( 'youtube', [ 'cookies' => 'VISITOR_INFO1_LIVE, YSC' ] );
} );
```

```php Kirby
'services' => [
	'google-tag-manager' => ['tag_id' => 'GTM-XXXXXXX'],
	'youtube'            => ['cookies' => 'VISITOR_INFO1_LIVE, YSC'],
],
```

```json HTML
{
	"services": {
		"google-tag-manager": { "tag_id": "GTM-XXXXXXX" },
		"youtube": { "cookies": "VISITOR_INFO1_LIVE, YSC" }
	}
}
```

A tracker preset prints the provider's official tag, held back until consent, so the page needs no copy of its own, such as Google's gtag snippet.

::: HTML
`npx @mawiswiss/silvertrail validate` names such a copy and the config line that replaces it.
:::

To remove a service, even one turned on elsewhere:

```php WordPress
add_filter( 'silvertrail_config', function ( $config ) {
	unset( $config['services']['google-maps'] );
	return $config;
} );
```

```php Kirby
'hooks' => [
	'silvertrail.config' => function (array $config) {
		unset($config['services']['google-maps']);
		return $config;
	},
],
```

```json HTML
{ "services": { "google-maps": false } }
```

::: WordPress
The Services tab marks each preset that code turned on, changed or removed. `wp silvertrail services` and the `silvertrail/list-services` ability show the same.
:::

::: Kirby
The Panel's Trackers and Embeds sections mark what the config sets, and `kirby silvertrail:services` lists every service.
:::

## Groups

The groups are `essential`, `preferences`, `statistics`, `marketing` and `external-media`.

::: WordPress
Add your own, or change one, with `silvertrail_register_group()` on the same action:
:::

::: Kirby HTML
Add your own, or change one, under `groups` in the config:
:::

```php WordPress
add_action( 'silvertrail_register', function () {
	silvertrail_register_group( 'support', [
		'name'        => 'Support',
		'description' => 'Lets you chat with us on this page.',
		'consent_api' => 'preferences',
	] );
} );
```

```php Kirby
'groups' => [
	'support' => [
		'name'        => 'Support',
		'description' => 'Lets you chat with us on this page.',
	],
],
```

```json HTML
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

::: WordPress
A group also takes `consent_api`, its category in the [WP Consent API](consent-signals.md#wp-consent-api): `functional`, `preferences`, `statistics`, `statistics-anonymous` or `marketing`, and `marketing` by default. `essential` is `functional`, `preferences` and `statistics` keep their names, and `marketing` and `external-media` are `marketing`.
:::

A group that asks in place suits embeds only. A service in it with a `tag_id` gets a warning, because the banner never prompts for it.

::: WordPress
So does one that lists `handles`.
:::

## The whole config

::: WordPress
The `silvertrail_config` filter runs last, after every registration and the admin's presets. It receives the whole config and returns it:
:::

::: Kirby
The `silvertrail.config` hook runs last, after the config's services and the Panel's presets. It receives the whole config and returns it:
:::

::: HTML
The config in the page's head is the whole config, so it has the last word itself, with `services`, `groups` and `google`.
:::

::: WordPress Kirby
```php
[
	'groups'   => [ 'essential' => [ 'name' => …, 'description' => …, 'locked' => true, 'consent_api' => 'functional', 'in_place' => false ], … ],
	'services' => [ 'hubspot' => [ 'group' => 'marketing', 'name' => 'HubSpot', … every key from the table above ], … ],
	'google'   => [ 'mode' => 'basic', 'url_passthrough' => false ],
]
```
:::

Under `google`, `mode` is `basic` or `advanced`, and `url_passthrough` passes ad click IDs in links while ad cookies are denied:

```php WordPress
add_filter( 'silvertrail_config', function ( $config ) {
	$config['google']['mode']            = 'advanced';
	$config['google']['url_passthrough'] = true;
	return $config;
} );
```

```php Kirby
'hooks' => [
	'silvertrail.config' => function (array $config) {
		$config['google']['mode']            = 'advanced';
		$config['google']['url_passthrough'] = true;
		return $config;
	},
],
```

```json HTML
{ "google": { "mode": "advanced", "url_passthrough": true } }
```

Unknown keys, unknown Consent Mode types, a service in a group that does not exist and a tracker ID from code that does not fit its preset are each reported.

::: WordPress
Each triggers a `_doing_it_wrong` notice, and `wp silvertrail validate` lists them.
:::

::: Kirby
`kirby silvertrail:validate` lists them.
:::

::: HTML
`npx @mawiswiss/silvertrail validate` lists them.
:::

## Gate a script

Mark a script in the HTML, and the browser ignores it until the visitor agrees to its service:

```html
<script type="text/plain" data-silvertrail="hubspot" src="https://js.hs-scripts.com/123.js"></script>
```

Then Silvertrail swaps in a real script and keeps the order of inline and external scripts. A module keeps its type in `data-silvertrail-type`:

```html
<script type="text/plain" data-silvertrail="hubspot" data-silvertrail-type="module" src="/widget.js"></script>
```

::: Kirby
Silvertrail goes through the finished page's scripts. A script whose `src` matches a service's `hosts` waits by itself, and `data-silvertrail` alone holds a script back, inline code included, so code that calls a tracker can be written as it is:

```html
<script data-silvertrail="hubspot">_hsq.push(['trackPageView']);</script>
```

Scripts of essential and exempt services, and scripts with another type, such as JSON-LD, stay as they are.
:::

::: WordPress
A script that WordPress enqueues needs no change. List its handle under the service's `handles`, and Silvertrail gates it together with the code WordPress adds before and after it. Data from `wp_localize_script()` stays as it is, because it loads nothing.

To find the handle of a script another plugin adds, open the page's source. WordPress prints the script as `<script src="…" id="example-tracker-js">`, and the handle is the ID without `-js`:

```php
add_action( 'silvertrail_register', function () {
	silvertrail_register_service( 'example-tracker', [
		'group'   => 'statistics',
		'name'    => 'Example Tracker',
		'purpose' => 'Counts visits and page views.',
		'handles' => [ 'example-tracker' ],
		'hosts'   => [ 'cdn.example-tracker.com', 'collect.example-tracker.com' ],
	] );
} );
```

A script that a plugin prints as plain HTML has no handle. Ask its author for a filter, or turn the plugin's output off and print the tag yourself, gated as above.
:::

A gated script that waits for `DOMContentLoaded` misses it, because the event has passed by the time the visitor agrees. Such a service starts only on the next page. The Leak check reports it.

## Embeds

Every `<iframe>` whose address matches a service's `hosts` waits in an empty `<template>` behind a placeholder, unless the service is essential. The placeholder asks for this once or for good, and opens no banner.

::: WordPress
Silvertrail finds them in oEmbeds, in post content, in Custom HTML blocks anywhere, including templates, template parts and patterns, and in text and HTML widgets. An iframe that the theme prints in PHP passes none of these filters. Render it as a Custom HTML block, so it gets its placeholder too:

```php
echo do_blocks( '<!-- wp:html --><iframe src="https://www.youtube-nocookie.com/embed/VIDEO" title="Video"></iframe><!-- /wp:html -->' );
```
:::

::: Kirby
Silvertrail finds every iframe in the finished page, from the `(video:)` tag too. Kirby's page cache keeps the finished page, so a cached page waits for consent as well.
:::

::: HTML
The page carries the placeholder itself, with the iframe inside its `<template>`, as [below](#the-markup-on-an-html-page).
:::

### The placeholder's size

The placeholder takes the size of its iframe, so the page does not move when the embed loads.

::: WordPress Kirby
Silvertrail reads the iframe's `width` and `height` attributes and the `width`, `height` and `aspect-ratio` in its inline style. A height in pixels stays as it is, as it would for the iframe, and a pixel width shrinks to fit the column. An iframe that names no size gets 16:9.
:::

::: WordPress
Inside an embed block, in a theme with responsive embeds, the placeholder keeps the block's aspect ratio.
:::

::: HTML
No server reads the iframe, so the placeholder's `style` carries the size as `--silvertrail-embed-width`, `--silvertrail-embed-height` and `--silvertrail-embed-ratio`. Set them to the iframe's size when you copy a placeholder.
:::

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

::: WordPress
The `silvertrail_embed_actions` filter adds them, with no template of your own. It also receives the placeholder's service ID, so a button can appear on some placeholders only.
:::

::: Kirby
The `silvertrail.embedActions` hook adds them, with no template of your own. It also receives the placeholder's service ID, so a button can appear on some placeholders only.
:::

::: HTML
Add the button to the placeholder's markup, as [Allow services from HTML](api.md#allow-services-from-html) shows.
:::

```php WordPress
add_filter( 'silvertrail_embed_actions', function ( array $actions, string $service ): array {
	$actions[] = [ 'label' => __( 'Always allow all external media', 'my-theme' ), 'grant' => 'external-media' ];
	$actions[] = [ 'label' => __( 'Privacy settings', 'my-theme' ), 'open' => true ];
	return $actions;
}, 10, 2 );
```

```php Kirby
'hooks' => [
	'silvertrail.embedActions' => function (array $actions, string $service) {
		$actions[] = ['label' => 'Always allow all external media', 'grant' => ['external-media']];
		return $actions;
	},
],
```

::: WordPress Kirby
| Key | Type | What it does |
| --- | --- | --- |
| `label` | string | The button's text. Silvertrail's texts do not include it, so translate it yourself. |
| `grant` | string or list | Service or group IDs. A group stands for all its services. The button adds them to the visitor's choice, and every placeholder of these services on the page loads. |
| `open` | bool | Opens the preferences, where the visitor chooses per service. Used when `grant` is not set. |

A button without a label, or whose `grant` names no service that needs consent, is left out. A template of your own, `embed.php`, shows the buttons only if it renders `$args['actions']`, as Silvertrail's own does. The [API](api.md#allow-services-from-html) shows the attribute behind the `grant` button, for a button elsewhere on the page.
:::

A grant counts like "Always allow": it is recorded with the source `embed`, and the banner still asks about the rest.

::: WordPress Kirby
[Styling](styling.md#templates) shows how to change the placeholder's markup.
:::

::: HTML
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
:::

To read the visitor's choice, see the [API](api.md).
