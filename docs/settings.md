# Settings

Settings decide how the banner looks and behaves and what Silvertrail keeps, and code can set every one of them.

## Set in code

::: WordPress
The `silvertrail_settings` filter sets any setting, and code wins over the admin. The admin locks a field that code sets, marks it "Set in code" beside its name, and keeps the admin's own value underneath.
:::

::: Kirby
The settings go into the config under their own names, and the config wins over the Panel. The Panel locks a field that the config sets and shows the value from code.
:::

::: HTML
The settings go into the config under their own names.
:::

```php WordPress
add_filter( 'silvertrail_settings', function ( $settings ) {
	$settings['expiry_months'] = 12;
	$settings['records']       = true;
	return $settings;
} );
```

```php Kirby
'mawiswiss.silvertrail' => [
	'expiry_months' => 12,
	'records'       => true,
],
```

```json HTML
{ "expiry_months": 12, "records": true, "record": "/consent" }
```

| Key | Values | Default |
| --- | --- | --- |
| `enabled` | bool. Turned off, Silvertrail adds nothing to the site: no banner, no blocking, none of its tags. | `true` |
| `layout` | `'modal'` (a dialog in the middle), `'box'` (the bottom right corner) or `'bar'` (across the page) | `'modal'` |
| `bar_position` | `'top'` or `'bottom'`, the edge the bar sits on | `'top'` |
| `require_choice` | bool. Turned on, the banner stays until the visitor chooses. Turned off, the close button, a click outside or Escape closes it without storing anything. `'modal'` always dims the page, and so does `'bar'` while it shows the preferences as the same centred dialog. `'box'` and the bar itself dim it only while a choice is required. `null` requires a choice for `'modal'` only. | `null` |
| `trail` | bool. The preferences list what the page held back and loaded. | `true` |
| `records` | bool. Keeps a [record](records.md) of each decision. | `false` |
| `expiry_months` | 1 to 13, how long the choice lasts in the browser | `6` |
| `gpc` | bool. [Global Privacy Control](consent-signals.md#global-privacy-control) counts as "only essential". | `true` |
| `webmcp` | bool. Offers agents the [WebMCP](agents.md#webmcp) tools in browsers that support WebMCP. | `true` |

::: WordPress Kirby
| Key | Values | Default |
| --- | --- | --- |
| `appearance` | `'light'` or `'dark'`. The default `'theme'` follows the site's own colours. | `'theme'` |
| `floating_button` | `'never'`, `'auto'` for pages without a link to `#silvertrail`, or `'always'` | `'never'` |
| `floating_position` | `'left'` or `'right'`, the bottom corner of the floating button | `'left'` |
| `load_css` | bool. Turned off, [your own stylesheet](styling.md#your-own-stylesheet) is the whole stylesheet. | `true` |
| `retention_days` | 30 to 3650, how long records are kept | `365` |
| `webmcp_tokens` | list of WebMCP origin trial tokens, printed in the page head until they expire | `[]` |
:::

An unknown key or an invalid value is reported, and an invalid value falls back to the nearest valid one, or to the default.

::: WordPress
Each triggers a `_doing_it_wrong` notice. A setting the admin left at its default follows a new default in a later version. `wp silvertrail settings` and the `silvertrail/get-settings` ability list every value and whether it comes from `code`, `admin` or `default`.

The presets and the texts are not in this filter. They have their own code paths: [presets](services.md#presets) through `silvertrail_register_service()` and [texts](texts.md) through the theme's JSON files.
:::

::: Kirby
`kirby silvertrail:validate` names them. A setting the Panel left at its default follows a new default in a later version. `kirby silvertrail:settings` lists every value and whether it comes from `code`, `panel` or `default`. `appearance` also takes any other value, which then follows the `design` option's background.
:::

::: HTML
`npx @mawiswiss/silvertrail validate` names them, and it compares the banner with `layout` and `bar_position`.

An HTML page has no setting for the appearance, the floating button or its corner, because they are part of the page's markup: `data-silvertrail-appearance` on the banner and the placeholders, and the floating button from `reopen.en.html`. There is no `load_css` either, because the page links its own stylesheet, and the check reports it as an unknown key. Records are kept by your own `record` endpoint, so there is no `retention_days`, and a WebMCP trial token goes into the head as `<meta http-equiv="origin-trial">`, so there is no `webmcp_tokens`.
:::

## In the admin

::: WordPress
Settings › Silvertrail holds these decisions in its tabs:

- **Top of the page:** `enabled`.
- **Design:** `layout`, `bar_position`, `appearance`, `require_choice`, `floating_button` and `floating_position`.
- **Texts:** `imprint_page`, under Links.
- **Tools:** `records`.

The others are set in code only.
:::

::: Kirby
The Panel gets a Privacy tab once the site's blueprint, `site/blueprints/site.yml`, adds it:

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

A field left empty keeps its default, which its help names. No field shows or hides another, so nothing moves while an editor works. Saving the tab keeps what the Panel had stored for a field the config sets, so that returns once the config lets go. Cards at the top count the services, say whether and how the banner shows, count the mistakes in the config and link to the Leak check. The side column lists those mistakes, the services by group and the honour licence. Kirby empties its page cache when the tab is saved, so the next visitor gets the change.
:::

::: HTML
An HTML page has no admin. Its config holds every decision.
:::

## Keys of this platform only

::: WordPress
| Key | Values | Default |
| --- | --- | --- |
| `imprint_page` | page ID, `0` for none. The banner links it once the page is published. See [Privacy and imprint pages](privacy-pages.md). | `0` |

The privacy page is WordPress's own setting, and the design comes from the theme, as [Style the banner](styling.md) shows.
:::

::: Kirby
| Key | Default | What it does |
| --- | --- | --- |
| `privacy` | empty | The privacy policy, as a page ID or a URL. The banner links it, and Silvertrail's own service names it. Without it, the page picked in the Panel counts. |
| `imprint` | empty | The imprint, as a page ID or a URL. Without it, the page picked in the Panel counts. |
| `locale` | `'en'` | The language of a site without Kirby languages. A multi-language site uses the current language. |
| `revision` | `0` | The lowest consent revision. Silvertrail counts the revision itself, so set it only when `data_root` was lost, to the last revision the Panel showed. See [Asking again](api.md#asking-again). |
| `texts` | empty | Texts by language code, such as `de`, with the keys from [Texts](texts.md). |
| `gpc_since` | none | The date Global Privacy Control applies from, as `YYYY-MM-DD`, for `/.well-known/gpc.json`. |
| `data_root` | `site/logs/silvertrail` | The folder that keeps the consent records and the revision counter. Keep it across deploys. |
| `design` | empty | The site's design tokens by name, such as `['background' => '#101820', 'text' => '#f5f5f5', 'accent' => '#ffcc00']`. See [Style the banner](styling.md). |
:::

::: HTML
`silvertrail.schema.json` in the package describes the config for an editor or an agent.

| Key | Default | What it does |
| --- | --- | --- |
| `privacy` | empty | The privacy policy's URL, for Silvertrail's own service. The banner's markup links it too. |
| `locale` | `"en"` | The language when the page's `<html lang>` names none. |
| `revision` | `1` | Raise it to ask every visitor again. See [Asking again](api.md#asking-again). |
| `texts` | empty | The script's own texts by language code, such as `de`, with the keys from [Texts](texts.md). The banner's texts are in its markup. |
| `google` | empty | Google Consent Mode's `mode` and `url_passthrough`, as [The whole config](services.md#the-whole-config) describes. |
| `path` | `"/"` | The path of the consent cookie, for a site in a subfolder. |
| `record` | empty | A URL of your own that receives each decision. See [Records](records.md). |
:::

::: WordPress
## Preview while switched off

While `enabled` is off, add `?silvertrail-preview` to any URL to see that page as visitors would get it with Silvertrail on. Choices made in a preview are not recorded, and the Leak check scans as if Silvertrail were on.
:::
