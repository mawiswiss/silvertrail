# Leak check

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

The Leak check shows what a page loads from other servers before and after consent, so a site can see that nothing slips through. The same scenarios run in a Playwright suite.

## In the admin

An HTML site has no admin. `npx @mawiswiss/silvertrail validate --browser` runs the same scenarios, as [On the shell](#on-the-shell) shows.

## On the shell

`npx @mawiswiss/silvertrail validate` reads every HTML file in the folder, makes no request, and exits with 1 when it finds an issue:

- a script, iframe, stylesheet, font or image from another site that loads before consent, with the markup that holds it back, also on a page without the head block. For a preset's own tag, such as Google's gtag snippet, it names the config line that replaces it;
- a mistake in the config, in the words WordPress uses;
- a page without the head block, a `silvertrail.js` that is deferred, not first or not in the site, and a config after the script;
- a banner without a switch for a service, with one for a service the config lacks, or without one of its buttons.

It warns when nothing opens the preferences, when a held-back script waits for an unknown service or loads a tag the config's `tag_id` already adds, when the banner links a page the site does not have, such as an imprint, when the config names no privacy page, and when pages carry different configs. `--host=example.com` counts that host as the site's own, and `--json` prints the findings for a script.

It runs no JavaScript, so a clean result says nothing about what scripts load once they run. `npx @mawiswiss/silvertrail validate --browser` also opens the pages in the project's own Playwright and runs the scenarios above: a first visit, declining, agreeing, a reload and each service on its own. Every request to another site is recorded and refused, so a test run sends nothing out. It sees the requests the page makes itself, not those a refused script would have made.

## In CI

`testing/expect-no-leaks.mjs` runs the same scenarios in a Playwright suite. Import it from the plugin's or the package's folder, because it shares the analysis in `assets/scan-findings.js`, and use a fresh browser context, so no consent cookie is set.

Install the package first, with `npm install --save-dev @mawiswiss/silvertrail`.

```js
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
