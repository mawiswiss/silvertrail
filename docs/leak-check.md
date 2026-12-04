# Leak check

The Leak check shows what a page loads from other servers before and after consent, so a site can see that nothing slips through. The same scenarios run in a Playwright suite.

## In the admin

::: WordPress
Under Settings › Silvertrail › Tools, the Leak check opens each page you list in a frame, as a logged-out, first-time visitor.
:::

::: Kirby
A Panel user opens the Leak check at `/silvertrail/leak-check`, which the Privacy tab links to, and anyone without Panel access is sent to the Panel's login. It opens each page you list in a frame, as a first-time visitor, and scans as if Silvertrail were on, also while `enabled` is off. Its choices are not recorded.
:::

::: HTML
An HTML site has no admin. `npx @mawiswiss/silvertrail validate --browser` runs the same scenarios, as [On the shell](#on-the-shell) shows.
:::

::: WordPress Kirby
It looks at every page four times: before a choice, after declining, after agreeing to everything, and after loading the page again with that consent. Then it agrees to each service on its own. The report shows:

- What needs guarding: every other server contacted before a choice or after declining, with what to do about it.
- Each service, whether it stays quiet until the visitor agrees, whether it then starts at once, and whether agreeing to it also starts another service. Two services that grant the same Consent Mode type do that, such as Google Tag Manager next to Google Analytics.
- Services that start only after a reload. That happens when server code checks the choice before printing a tag, or when a gated script waits for `DOMContentLoaded`, which has passed by the time the visitor agrees. A visitor who agrees then misses the service until the next page.
- Hosts contacted after agreeing that no service lists, with the service that seems to own them.
:::

::: WordPress
Turning a matching preset on from the report opens the Services tab with its box ticked, ready to save. A prompt below the report, ready to paste into an AI assistant, asks for the provider, purpose and privacy policy of each service it found, as the banner lists them.

Agreeing in the frame is real, so the site's trackers count one visit from your browser. The check keeps its choice in its own cookie, `silvertrail_scan`, which lasts ten minutes. It writes no consent record, and it puts your own cookies back when it ends or is cancelled. It sees what a page loads and the frames it embeds, not what happens inside those frames or after a click. An optimiser that delays JavaScript until the first mouse move or key press, such as the Delay JavaScript option of WP Rocket, keeps those scripts out of every phase, so turn it off while you scan.

The frame loads the page with `?silvertrail-scan`, which renders it without a logged-in user and without the visitor's stored choice. That only takes privileges away, so it needs no nonce. A page cache that ignores query strings would serve the cached page instead, so scan with the cache off or bypassed.
:::

## On the shell

::: WordPress
WordPress has no shell command for this. The Leak check in the admin and the Playwright helpers [below](#in-ci) cover it.
:::

::: Kirby
`kirby silvertrail:html-check` renders the home page and the listed pages, or the page IDs it gets separated by commas, and lists what their HTML loads from other hosts before consent: scripts, frames, styles, fonts, images and media, each with the service it belongs to. `--url` names the site's address when the config has no `url`, so the command can tell the site's own files apart.

It runs no JavaScript, so a clean result says nothing about what scripts load once they run. The Leak check in the Panel and the Playwright helpers [below](#in-ci) see that.
:::

::: HTML
`npx @mawiswiss/silvertrail validate` reads every HTML file in the folder, makes no request, and exits with 1 when it finds an issue:

- a script, iframe, stylesheet, font or image from another site that loads before consent, with the markup that holds it back, also on a page without the head block. For a preset's own tag, such as Google's gtag snippet, it names the config line that replaces it;
- a mistake in the config, in the words WordPress uses;
- a page without the head block, a `silvertrail.js` that is deferred, not first or not in the site, and a config after the script;
- a banner without a switch for a service, with one for a service the config lacks, or without one of its buttons.

It warns when nothing opens the preferences, when a held-back script waits for an unknown service or loads a tag the config's `tag_id` already adds, when the banner links a page the site does not have, such as an imprint, when the config names no privacy page, and when pages carry different configs. `--host=example.com` counts that host as the site's own, and `--json` prints the findings for a script.

It runs no JavaScript, so a clean result says nothing about what scripts load once they run. `npx @mawiswiss/silvertrail validate --browser` also opens the pages in the project's own Playwright and runs the scenarios above: a first visit, declining, agreeing, a reload and each service on its own. Every request to another site is recorded and refused, so a test run sends nothing out. It sees the requests the page makes itself, not those a refused script would have made.
:::

## In CI

`testing/expect-no-leaks.mjs` runs the same scenarios in a Playwright suite. Import it from the plugin's or the package's folder, because it shares the analysis in `assets/scan-findings.js`, and use a fresh browser context, so no consent cookie is set.

::: HTML
Install the package first, with `npm install --save-dev @mawiswiss/silvertrail`.
:::

```js WordPress
import { expectConsentWorks } from '../wp-content/plugins/silvertrail/testing/expect-no-leaks.mjs';
```

```js Kirby
import { expectConsentWorks } from '../site/plugins/silvertrail/testing/expect-no-leaks.mjs';
```

```js HTML
import { expectConsentWorks } from '@mawiswiss/silvertrail/testing/expect-no-leaks.mjs';
```

Then:

```js
test('consent works on the pages that matter', async ({ page }) => {
	await expectConsentWorks(page, ['/', '/contact/'], { allow: ['cdn.example.com'] });
});
```

| Function | Does |
| --- | --- |
| `expectConsentWorks(page, urls, { allow, wait })` | Runs every scenario on each page and fails with one line per finding. |
| `checkConsent(page, urls, { wait })` | Runs the same scenarios and returns the findings instead of failing, in the shape the Leak check's report uses. |
| `describeFindings(result, { allow })` | Turns the findings of `checkConsent` into the lines `expectConsentWorks` fails with. |
| `expectNoLeaks(page, url, { allow, wait })` | Checks only the first visit and fails when the page contacts another host. |
| `collectLeaks(page, url, { allow, wait })` | Returns the other hosts a first visit contacts, sorted. |

`allow` lists hosts, or service IDs for `expectConsentWorks` and `describeFindings`, that may load. A host also allows its subdomains. `wait` is the time in milliseconds to wait after each load or choice for late requests, 1500 by default. The page needs Silvertrail running, or `checkConsent` throws.
