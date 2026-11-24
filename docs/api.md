# API

The API reads the visitor's choice, changes it and opens the preferences. Other code and the site's own scripts use it to base their own decisions on the same choice that Google gets. Every hook Silvertrail offers is listed at the end, with the page that explains it.

## PHP functions

::: WordPress
| Function | Returns or does |
| --- | --- |
| `silvertrail_register_service( string $id, array $args = [] )` | Registers a service, or turns on and changes a preset. Call it on the `silvertrail_register` action. [Services](services.md#register-a-service) lists the keys. |
| `silvertrail_register_group( string $id, array $args )` | Registers a group, or changes one. Call it on the same action. [Groups](services.md#groups) lists the keys. |
| `silvertrail_has( string $service ): bool` | Whether the visitor agreed to the service, or to every service of the group. |
| `silvertrail_state( string $id ): array` | The choice for the service or the group, in the same shape as [`state()`](#javascript) in the browser. |
| `silvertrail_config(): array` | The final config, in the shape the [whole config](services.md#the-whole-config) receives. Call it on `init` or later. |
:::

::: Kirby
`silvertrail()->has('youtube')` says whether the visitor allowed a service, or every service of a group. `silvertrail()->state('statistics')` returns the choice for a service or a group, in the same shape as [`state()`](#javascript) in the browser.
:::

::: HTML
An HTML page has no PHP, so it reads the choice in the browser, as [below](#javascript).
:::

```php WordPress
if ( silvertrail_has( 'hubspot' ) ) {
	wp_remote_post( 'https://api.example.com/subscribe', [ 'body' => [ 'email' => $email ] ] );
}
```

```php Kirby
if (silvertrail()->has('hubspot')) {
	Remote::post('https://api.example.com/subscribe', ['data' => ['email' => $email]]);
}
```

::: WordPress
`silvertrail_has()` reads the cookie and the `Sec-GPC` header. Essential services always return `true`, and an unknown ID returns `false`. An ID that names both a service and a group means the service, as in the browser. `silvertrail_state()` reads the same. Use it only on requests a page cache never serves, such as form posts and REST calls. Pages render every gated thing blocked, and the browser decides, so never use it to decide what a page prints.
:::

::: Kirby
Both read the cookie, so Kirby renders a page that calls them anew for every visitor who has made a choice.
:::

## JavaScript

`window.silvertrail` reads and changes the choice in the browser:

```js
if (window.silvertrail.has('hubspot')) {
	startHubSpotForms();
}

window.silvertrail.open();
window.silvertrail.set(['google-analytics', 'youtube']);
window.silvertrail.revoke('marketing');
```

| Call | Returns or does |
| --- | --- |
| `has(id)` | Whether the visitor agreed to the service, or to every service of the group. Essential services are always `true`. |
| `state(id)` | `{ status, granted, denied }`: `status` is `granted` when the visitor agreed to the service or to every service of the group, `mixed` when they agreed to some, and `denied` otherwise. `granted` and `denied` list the service IDs on each side. |
| `set(ids)` | Stores exactly these services as the choice. Unknown and essential IDs are ignored. |
| `grant(ids)` | Adds a service, a group or a list of them to the choice, as "Always allow" on an embed does. |
| `revoke(ids)` | Removes a service, a group or a list of them from the choice and leaves the rest as it is. What already runs on the page stops on the next page view. |
| `open()` | Opens the preferences. |
| `decided()` | Whether the visitor made a full choice. A grant from an embed alone does not count. |
| `trail()` | `{ held, loaded }`: the services the page held back and the other hosts it loaded from. |
| `reset()` | Forgets the choice in this browser, so the next page view is a first visit. Meant for testing. |

A group stands for all its services, and an ID that names both a service and a group means the service. Each call stores one choice and fires one `silvertrail:change`, whatever it names.

`has()` answers whether something may run, so a group counts only when every one of its services is allowed. `state()` is for showing the choice, such as a toggle with `aria-pressed="mixed"`, as the [recipe for the privacy policy](recipes.md#quick-actions-on-the-privacy-policy) does, or a list of what the visitor allowed:

```js
const { status, granted, denied } = window.silvertrail.state('external-media');
// status: 'mixed', granted: ['youtube'], denied: ['vimeo', 'google-maps']
```

Essential services are always in `granted`. An ID that names no service and no group with services lands in `denied` as it is. A visitor who has not chosen yet reads as `denied`, and `decided()` tells the two apart.

Silvertrail's script loads with `defer`, so `window.silvertrail` exists from `DOMContentLoaded` on. An inline script runs earlier, so it waits for that event before it calls the API.

### Open the preferences

`open()` opens the preferences from a script, such as a button of your own. HTML needs no script for it: any link to `#silvertrail` and any element with `data-silvertrail-open` open them as well.

```html
<a href="#silvertrail">Privacy settings</a>
<button type="button" data-silvertrail-open>Privacy settings</button>
```

[Reopen the preferences](reopen.md) covers the shortcode, the blocks, menus and the floating button.

### Allow services from HTML

Any element with `data-silvertrail-grant` allows the services and groups it names, separated by spaces, when clicked. It works like `grant()`, so the visitor's choice keeps the rest, and every placeholder of these services on the page loads.

```html
<button type="button" data-silvertrail-grant="youtube vimeo">Allow all videos</button>
<button type="button" data-silvertrail-grant="external-media">Allow all external media</button>
```

Unknown and essential IDs are ignored. The grant is recorded with the source `embed`. To put such a button on every embed placeholder, see [More buttons on the placeholder](services.md#more-buttons-on-the-placeholder). A button that withdraws or toggles needs a few lines of script, as in the [recipe for the privacy policy](recipes.md#quick-actions-on-the-privacy-policy).

## Events

`silvertrail:change` fires on `window` after every choice:

```js
window.addEventListener('silvertrail:change', (event) => {
	const { consents, silent, source } = event.detail;
});
```

| Field | What it holds |
| --- | --- |
| `consents` | The IDs of the services the visitor agreed to, without the essential ones. |
| `silent` | `true` when the choice came from Global Privacy Control or a `before-prompt` answer, without the visitor. |
| `source` | `banner`, `embed`, `gpc`, `hook` or `agent`. |

`silvertrail:before-prompt` fires on `window` once per page view for a visitor who has not chosen yet, before the banner opens. It also fires on a site that needs no banner because its services all ask in place, and never under Global Privacy Control. Add the listener in a script that runs before `DOMContentLoaded`, such as an inline, deferred or module script, because an `async` script may come too late. It answers with `prompt`, `accept-all` or `reject-all`, or with a promise of one:

```js
window.addEventListener('silvertrail:before-prompt', (event) => {
	event.detail.respondWith(fetch('/my-region-check').then((r) => r.text()));
});
```

An answer that fails or takes longer than three seconds opens the banner. `accept-all` and `reject-all` store the choice with the source `hook`. The [recipes](recipes.md#answer-the-banner-in-code) build on this event to decide by region.

## The cookie

Silvertrail keeps the choice in one first-party cookie, `silvertrail`. Its path is the site's home path, it lasts `expiry_months`, and it is `SameSite=Lax`, plus `Secure` on HTTPS.

::: WordPress
On a multisite network, every site but the main one adds its ID, as in `silvertrail_3`. The Leak check uses `silvertrail_scan` for ten minutes and leaves the visitor's own cookie alone.
:::

::: HTML
The config's `path` sets the cookie's path, for a site in a subfolder.
:::

Its value is URL-encoded JSON:

```json
{ "n": 3, "c": ["google-analytics", "youtube"], "t": 1763452800, "g": 1, "i": "9f86d081884c7d659a2feaa0c55ad015" }
```

| Field | What it holds |
| --- | --- |
| `n` | The revision of the services when the visitor chose. A cookie with a lower `n` than the site's is outdated, and the visitor is asked again. |
| `c` | The services the visitor agreed to, without the essential ones. |
| `t` | The time of the choice, in seconds since 1970. |
| `p` | `1` while only an embed's "Always allow" decided anything, so the banner still asks. |
| `g` | `1` when the choice was made while the browser sent Global Privacy Control. |
| `i` | A random consent ID, set only while records are on. |
| `h` | On an HTML page, a short hash of the services that need consent when the visitor chose. |

Read the choice through `window.silvertrail`, not from the cookie directly, because it also applies the revision and Global Privacy Control.

### Asking again

::: WordPress
Silvertrail keeps a revision that rises by itself whenever the set of services changes, and every visitor then decides again. `wp silvertrail ask-again` raises it by hand, for example after changing what a service does.
:::

::: Kirby
Silvertrail keeps a revision that rises by itself whenever the set of services changes, and every visitor then decides again. **Ask everyone again** in the Panel, or `kirby silvertrail:ask-again`, raises it by hand, for example after changing what a service does, and empties the page cache. After a deploy that changes the services, empty the page cache yourself, because a cached page carries the old revision.
:::

::: HTML
An HTML page has no server to count, so the script compares a hash of the services that need consent with the cookie's `h`. When a service is added or removed, the hash changes and every visitor decides again. A cached page that still carries the old services asks once more. Raise `revision` in the config for a change the services do not show.
:::

## Hooks

::: WordPress
| Hook | Kind | Receives | Explained in |
| --- | --- | --- | --- |
| `silvertrail_register` | action | nothing | [Services and groups](services.md#register-a-service) |
| `silvertrail_config` | filter | `$config`: the groups, the services and `google`. It runs last. | [The whole config](services.md#the-whole-config) |
| `silvertrail_settings` | filter | `$settings`: every setting but the presets and the texts | [Settings](settings.md#set-in-code) |
| `silvertrail_design` | filter | `$design`, the design values, and `$appearance`, `light` or `dark` | [Single values](styling.md#single-values) |
| `silvertrail_embed_actions` | filter | `$actions`: the extra buttons on an embed placeholder, and `$service`, its service ID | [More buttons on the placeholder](services.md#more-buttons-on-the-placeholder) |
| `silvertrail_reopen_icon` | filter | `$icon`: the floating button's icon, as inline SVG or an `<img>` | [Floating button](reopen.md#floating-button) |
| `silvertrail_translation` | filter | `$translation`, the theme's JSON file or `''`, and `$locale` | [Ship texts from a plugin](texts.md#ship-texts-from-a-plugin) |
| `silvertrail_texts` | filter | `$texts`: every text in the visitor's language | [The texts filter](texts.md#the-texts-filter) |
| `silvertrail_recorded` | action | `$record`: `consent_id`, `revision`, `choices`, `source` and `created_at` | [Keep records elsewhere](records.md#keep-records-elsewhere) |
:::

::: Kirby
The hooks go under `hooks` in the site config. Each one gets the value under the name shown and returns it:

| Hook | Receives | Explained in |
| --- | --- | --- |
| `silvertrail.config` | `$config`: the groups, the services and `google`. It runs last. | [The whole config](services.md#the-whole-config) |
| `silvertrail.settings` | `$settings`: every setting | [Settings](settings.md#set-in-code) |
| `silvertrail.design` | `$design`, the design values, and `$mode`, `light` or `dark` | [Single values](styling.md#single-values) |
| `silvertrail.embedActions` | `$actions`: the extra buttons on an embed placeholder, and `$service`, its service ID | [More buttons on the placeholder](services.md#more-buttons-on-the-placeholder) |
| `silvertrail.reopenIcon` | `$icon`: the floating button's icon, as inline SVG or an `<img>` | [Floating button](reopen.md#floating-button) |
| `silvertrail.translation` | `$translation` and `$locale` | [Texts](texts.md#where-texts-come-from) |
| `silvertrail.texts` | `$texts`: every text in the visitor's language | [Texts](texts.md#where-texts-come-from) |
| `silvertrail.recorded` | `$record`: `consent_id`, `revision`, `choices`, `source` and `created_at` | [Keep records elsewhere](records.md#keep-records-elsewhere) |

```php
'hooks' => [
	'silvertrail.embedActions' => function (array $actions, string $service) {
		$actions[] = ['label' => 'Allow all media', 'grant' => ['external-media']];
		return $actions;
	},
],
```

`silvertrail.register` runs once the config's services are in, for a plugin that registers its own with `Silvertrail\Core\Config::register_service()`.
:::

The browser's hooks are the two [events](#events) above.

::: HTML
On an HTML page, they are the only hooks.
:::
