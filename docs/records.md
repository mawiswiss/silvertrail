# Records

Records keep a trace of each decision without knowing who made it. They are off by default, and a site can keep them in its own system instead.

## What is stored

::: WordPress
With records turned on under Tools, or `records` set to `true` in the [settings filter](settings.md), every decision is posted to `/wp-json/silvertrail/v1/record` and stored with:
:::

::: Kirby
With `records` turned on in the config or the Panel, every decision is posted to `/silvertrail/record` and kept as one line of JSON in `records.jsonl` under `data_root`, with:
:::

::: HTML
An HTML page has no server of its own to keep records. The script posts each decision to the `record` URL of the config as JSON:

```json
{ "i": "9f86d081884c7d659a2feaa0c55ad015", "n": 3, "c": ["google-analytics", "youtube"], "source": "banner" }
```

`i` is a random consent ID of 32 hex characters, kept in the visitor's cookie, and `''` while `records` is off. `n` is the revision, `c` lists the services the visitor agreed to, without the essential ones, and `source` is where the choice was made: `banner`, `embed`, `gpc`, `hook` or `agent`. The endpoint adds the time.
:::

::: WordPress Kirby
| Column | What it holds |
| --- | --- |
| `consent_id` | A random ID of 32 hex characters, kept in the visitor's cookie, so later decisions of the same browser share it. |
| `revision` | The revision of the services the visitor decided on. |
| `choices` | The services the visitor agreed to, as a JSON list, without the essential ones. |
| `source` | `banner`, `embed`, `gpc`, `hook` or `agent`. |
| `created_at` | The time, in UTC. |
:::

Silvertrail stores no IP address and no browser details, and the script sends none. The data comes from the browser and is not verified, because cached pages carry no nonce and anyone may post to the endpoint.

::: WordPress
Records live in the `{prefix}silvertrail_records` table and are deleted after `retention_days`, 365 by default, by a daily scheduled job. Choices made in a preview or by the Leak check are not recorded. The Tools tab and `wp silvertrail records export` download the records as CSV, with the columns above. When records are on, the privacy policy guide under Settings › Privacy suggests a paragraph on them.
:::

::: Kirby
Records older than `retention_days` go once a day as new ones come in, and `kirby silvertrail:records export` writes them as CSV. Kirby's `.htaccess` keeps the `site` folder private. On nginx, deny it as [Kirby's nginx guide](https://getkirby.com/docs/cookbook/setup/nginx) shows, or set `data_root` to a folder outside the web root. The Panel's system view warns when the site folder is public. PHP's built-in server, which `kirby/router.php` drives for local development, serves it anyway.
:::

::: HTML
Keeping, pruning and exporting the records is up to that endpoint.
:::

## Keep records elsewhere

::: WordPress
The `silvertrail_recorded` action fires for every decision, whether records are on or not. Hooking it is enough to make the endpoint exist and the browser post to it. It receives one array:

```php
[
	'consent_id' => '9f86d081884c7d659a2feaa0c55ad015', // '' while records are off.
	'revision'   => 3,
	'choices'    => [ 'google-analytics', 'youtube' ],
	'source'     => 'banner',
	'created_at' => '2026-11-18 14:05:09',
]
```

While records are off, the browser keeps no consent ID, so `consent_id` is `''`. The action runs inside the REST request, so keep it fast or hand the work to a scheduled event. [Recipes](recipes.md#send-each-decision-to-another-system) shows a complete example.
:::

::: Kirby
The `silvertrail.recorded` hook gets each decision as `$record`, whether records are on or not, with the columns above.
:::

::: HTML
The `record` URL is that system already.
:::
