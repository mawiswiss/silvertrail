# Silvertrail

A consent framework for the web, for any HTML page, built for AI agents that write a site and for the developers who check it. Silvertrail holds back each tracker, script and embed until the visitor agrees, asks through a cookie banner for now, and passes the choice on to Google Consent Mode and to the page's own code. It needs no build step and no server code, and a simple PHP page works the same way. The same core runs Silvertrail for [WordPress](https://wordpress.org/plugins/silvertrail/) and for [Kirby](https://packagist.org/packages/mawiswiss/silvertrail-kirby).

## Set up

```bash
npx @mawiswiss/silvertrail init
```

It copies `silvertrail.js`, `silvertrail.css` and `webmcp.js` to `silvertrail/`, writes `.well-known/gpc.json`, and adds a few lines to `AGENTS.md` so a coding agent keeps to the markup. Then put this first in each page's `<head>`:

```html
<link rel="stylesheet" href="/silvertrail/silvertrail.css">
<script type="application/json" id="silvertrail-config">
{ "services": { "google-analytics": { "tag_id": "G-XXXXXXXXXX" } }, "privacy": "/privacy.html" }
</script>
<script src="/silvertrail/silvertrail.js"></script>
```

Each page also carries the banner, and each embed sits in a placeholder. `npx @mawiswiss/silvertrail markup banner` and `npx @mawiswiss/silvertrail markup embeds` print them, in German with `--lang=de`. A script from another site gets `type="text/plain" data-silvertrail="<service>"`.

## Check

```bash
npx @mawiswiss/silvertrail check
```

It lists every issue and warning in the HTML files, such as a script or font that loads before consent, a banner without a service's switch, or a mistake in the config, and exits with 1 on an issue. It reads files only and contacts nobody. `--browser` also opens the pages in the project's own Playwright, with every request to another site blocked.

## Documentation

The [documentation](https://silvertrail.marcwieland.name/docs/?platform=html) covers the config, the markup and the check. Agents read the same pages for HTML as Markdown, starting at https://silvertrail.marcwieland.name/docs/html/index.md. Coding agents that read skills install the Silvertrail skill, which holds the markup to copy, with `npx skills add mawiswiss/silvertrail`, and Claude Code installs it as a plugin with `/plugin install silvertrail --marketplace mawiswiss/silvertrail`. [Cookie consent on a landing page](https://silvertrail.marcwieland.name/docs/landing-pages/?platform=html) walks through a new page.

## Free, with an honour licence

Silvertrail is free. When you are paid to put it on a client's site, consider supporting its development with a site licence at https://marcwieland.name/support/: 29 a year per site, or 199 a year for an agency with any number of sites, in dollars or euros. Nothing checks whether you bought one.

MIT licensed.
