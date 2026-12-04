# Shell

The shell shows what is active and where each value comes from, so a person or an agent can check their own work. Its output is written to be read by both.

::: WordPress
```bash
wp silvertrail services
wp silvertrail settings --format=json
wp silvertrail validate
wp silvertrail ask-again
wp silvertrail write-styles "A dark bar with rounded buttons" > silvertrail.css
wp silvertrail records export --file=records.csv
```

## services

Lists every service with its `id`, `group`, `name`, `consent` (`required` or `not needed`), `hosts` and `handles`. `--format` takes `table`, `csv`, `json` or `yaml`.

## settings

Lists every setting with its `key`, `value` and `source`: `code`, `admin` or `default`. The presets and the texts are left out, because they have their own code paths. `--format` takes `table`, `csv`, `json` or `yaml`, and JSON and YAML keep the values' types.

## validate

Builds the settings, the services and the texts of every installed language, and reports every problem in them: unknown keys, invalid values, a tag ID that does not fit its preset, a service in a missing group, a broken translation file and a WebMCP token that expired or is for another address. It also notes where each language's texts come from and until when each WebMCP token is valid.

When the privacy policy guide has not shown Silvertrail's current text yet, it warns and prints the text. With problems it fails with their number. Without, it reports success with the number of services. Run it after each change until it reports no problem.

## ask-again

Asks every visitor again on their next page view, as if they had never chosen, and prints the new revision. Silvertrail does this by itself whenever the set of services changes.

## write-styles

Sends the [styling brief](styling.md#write-with-ai) and the look you describe to the AI provider set up under Settings › Connectors, and prints the stylesheet it writes. Nothing is saved. It needs WordPress 7.0 or later.

```bash
wp silvertrail write-styles "A dark bar with rounded buttons" > wp-content/themes/my-theme/silvertrail/silvertrail.css
```

## records export

Writes the [records](records.md) as CSV to the standard output, or to the file given with `--file`. It fails while records are turned off.
:::

::: Kirby
The commands need [Kirby CLI](https://github.com/getkirby/cli).

| Command | What it does |
| --- | --- |
| `kirby silvertrail:validate` | Lists what the config gets wrong, or says it is fine. Run it after each change until it reports no problem. |
| `kirby silvertrail:services` | Lists the services with their group, consent and hosts. |
| `kirby silvertrail:settings` | Lists every setting with its value and its source: `code`, `panel` or `default`. |
| `kirby silvertrail:ask-again` | Asks every visitor again on their next page view, prints the new revision and empties the page cache. Silvertrail does this by itself whenever the set of services changes. |
| `kirby silvertrail:styling-brief` | Prints a brief for an AI to write `site/silvertrail/silvertrail.css`, with this site's layout, tokens and current file. Add the look you want at its end. |
| `kirby silvertrail:html-check` | Lists what the HTML of each page loads from other hosts before consent, without running JavaScript. The [Leak check](leak-check.md#on-the-shell) describes it. |
| `kirby silvertrail:records export --file=records.csv` | Exports the consent records as CSV, to the standard output without `--file`. |
| `kirby silvertrail:records prune` | Drops the records past `retention_days` at once. |
:::

::: HTML
The commands run with Node 18 or later, in the site's folder or with the folder as their argument.

| Command | What it does |
| --- | --- |
| `npx @mawiswiss/silvertrail init` | Copies `silvertrail.js`, `silvertrail.css` and `webmcp.js` to `silvertrail/`, writes `.well-known/gpc.json` and adds a few lines to `AGENTS.md`. `--no-agents` leaves that file alone. |
| `npx @mawiswiss/silvertrail update` | Copies the three files again, from the version `npx` runs. |
| `npx @mawiswiss/silvertrail validate` | Lists every issue and warning in the site's HTML files and exits with 1 on an issue. Run it after each change until it reports no issue. The [Leak check](leak-check.md#on-the-shell) describes it. |
| `npx @mawiswiss/silvertrail markup` | Prints `head`, `banner`, `embeds` or `reopen`, in German with `--lang=de`. |

`init` and a clean `validate` print the honour licence's one sentence. To ask every visitor again, raise `revision` in the config.
:::
