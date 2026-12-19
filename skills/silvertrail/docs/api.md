# API

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

The API reads the visitor's choice, changes it and opens the preferences. Other code and the site's own scripts use it to base their own decisions on the same choice that Google gets. Every hook Silvertrail offers is listed at the end, with the page that explains it.

## PHP functions

An HTML page has no PHP, so it reads the choice in the browser, as [below](#javascript).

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

The config's `path` sets the cookie's path, for a site in a subfolder.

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

An HTML page has no server to count, so the script compares a hash of the services that need consent with the cookie's `h`. When a service is added or removed, the hash changes and every visitor decides again. A cached page that still carries the old services asks once more. Raise `revision` in the config for a change the services do not show.

## Hooks

The browser's hooks are the two [events](#events) above.

On an HTML page, they are the only hooks.
