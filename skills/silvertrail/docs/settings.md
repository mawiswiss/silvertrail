# Settings

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

Settings decide how the banner looks and behaves and what Silvertrail keeps, and code can set every one of them.

## Set in code

The settings go into the config under their own names.

```json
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
| `webmcp` | bool. Offers agents the [WebMCP](agent-guide.md#webmcp) tools in browsers that support WebMCP. | `true` |

An unknown key or an invalid value is reported, and an invalid value falls back to the nearest valid one, or to the default.

`npx @mawiswiss/silvertrail validate` names them, and it compares the banner with `layout` and `bar_position`.

An HTML page has no setting for the appearance, the floating button or its corner, because they are part of the page's markup: `data-silvertrail-appearance` on the banner and the placeholders, and the floating button from `reopen.en.html`. There is no `load_css` either, because the page links its own stylesheet, and the check reports it as an unknown key. Records are kept by your own `record` endpoint, so there is no `retention_days`, and a WebMCP trial token goes into the head as `<meta http-equiv="origin-trial">`, so there is no `webmcp_tokens`.

## In the admin

An HTML page has no admin. Its config holds every decision.

## Keys of this platform only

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

