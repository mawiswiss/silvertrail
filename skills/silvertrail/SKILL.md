---
name: silvertrail
description: Use when working on a site that runs the Silvertrail cookie consent banner, a WordPress site or static HTML and simple PHP pages without a CMS, to register services, change its settings, style the banner, draft its privacy page and imprint, check what a page loads before and after consent, or debug a script or embed that loads without consent. Also use when a site needs a consent banner and Silvertrail is installed or asked for, including a landing page you write yourself.
---

# Silvertrail

Silvertrail holds back every service a site loads from other hosts until the visitor agrees, and passes the choice on. Everything works in code, and code wins over the admin.

## Where things are

The plugin folder is usually `wp-content/plugins/silvertrail/`. If it is not there, `wp plugin path silvertrail --dir` finds it. Read these files there:

- `docs/README.md`: how Silvertrail works and the list of every page in `docs/`, the complete reference for every hook, key, setting and attribute. Look things up there instead of guessing. `docs/api.md` has the PHP and JavaScript API and every hook, `docs/recipes.md` solves needs the plugin does not ship, such as regions, and `docs/privacy-pages.md` covers the privacy page and the imprint.
- `docs/agents.md`: the briefs to set up and to check a site, with the WebMCP tools and the abilities.
- `docs/styling.md`: the brief for styling the banner.

Without the plugin folder, https://silvertrail.marcwieland.name/llms.txt lists the same pages as Markdown.

## Set up or change a site

1. Register services in a small plugin or the theme, with `silvertrail_register_service()` on the `silvertrail_register` action. Set settings with the `silvertrail_settings` filter. Do not change them in the admin.
2. Run `wp silvertrail validate` until it reports no problem. `wp silvertrail services` and `wp silvertrail settings` show what is active and where each value comes from. Without a shell, the abilities `silvertrail/validate`, `silvertrail/list-services` and `silvertrail/get-settings` do the same through the MCP Adapter, and `silvertrail/update-presets` turns a preset on with its ID.
3. Check the result in a browser, as below.
4. Look after the privacy page and the imprint, as below.

## A site without a CMS

Static HTML and simple PHP pages get Silvertrail without a build step. You write the markup a CMS would print, and the script works on it in the browser. `web/` in this skill's folder holds that markup, rendered by Silvertrail's core: `banner.en.html`, `embeds.en.html` and `reopen.en.html`, and each in German as `*.de.html`. The full reference is `docs/README.md` and the pages it links, where code for these pages is labelled HTML, or https://silvertrail.marcwieland.name/docs/?platform=html.

1. Run `npx silvertrail init` in the site's folder. It copies the files to `silvertrail/`, writes `.well-known/gpc.json` and adds a few lines to `AGENTS.md`.
2. Put this first in each page's `<head>`, with the page's services in the config. Nothing may run before the script, and it has no `defer` or `async`:

   ```html
   <link rel="stylesheet" href="/silvertrail/silvertrail.css">
   <script type="application/json" id="silvertrail-config">
   { "services": { "google-analytics": { "tag_id": "G-XXXXXXXXXX" } }, "privacy": "/privacy.html" }
   </script>
   <script src="/silvertrail/silvertrail.js"></script>
   ```

3. Copy the banner in the page's language before `</body>`. Keep a switch for every service in the config, delete the others and any group left empty, and copy a service's `<li>` for one of your own. YouTube, Vimeo and Google Maps are on by default, and `"vimeo": false` in `services` turns one off. Point its privacy and imprint links at the site's own pages, and delete the imprint link on a site without one.
4. Put each embed in its placeholder, with the iframe inside the `<template>`. A preset's tag comes from its ID in the config, so delete the page's own copy of it, such as Google's gtag snippet. Any other script from another site gets `type="text/plain" data-silvertrail="<service>"`, and the service needs its `hosts` in the config.
5. Link `#silvertrail` in the footer, or add the floating button.
6. Run `npx silvertrail check` until it reports no issue, after every change. `npx silvertrail check --browser` also runs the Leak check in the project's Playwright, with every request to another site refused.

Do not load Silvertrail or anything else from a CDN: a request to another site before consent is what the check reports.

## Privacy and imprint pages

Follow `docs/privacy-pages.md`. In short: find out who runs the site, whether it sells and whom it addresses, and ask the owner what the site cannot tell you. Write the pages the site needs as drafts, never publish legal text yourself, and leave the owner's name and address as placeholders unless the owner gave them. Select the privacy page with `wp option update wp_page_for_privacy_policy <id>`. Set the imprint with `wp option patch insert silvertrail imprint_page <id>`. The banner links each page only once it is published. Add footer links to both pages only after the owner has published them, because a link to a draft leads visitors to a page they cannot open.

The page is a rough orientation, not legal advice. Verify each point against the site's actual case and the current law, and tell the owner which points a lawyer should check.

## Check a site in the browser

Follow "Brief: check the site" in `docs/agents.md`. In short: go through first visit, only essential, each service on its own and everything, reload after each choice, and compare the hosts the page loaded with the services.

With WebMCP, the page offers `get_cookie_consent`, `allow_only_essential`, `set_cookie_consent`, `get_page_trail` and `reset_cookie_consent`. Without it, call `window.silvertrail` in the page: `decided()`, `has(id)`, `set(ids)`, `trail()` and `reset()`. Use the browser's network list as well whenever you have one.

When Silvertrail is switched off, add `?silvertrail-preview` to an address to see the page as visitors would get it with Silvertrail on.

## Debug a leak

A host that loads without consent usually has one of these causes:

- A script that is not gated: give it `type="text/plain"` and `data-silvertrail`, or list its WordPress handle under the service's `handles`.
- An embed whose host is missing from the service's `hosts`.
- A service the site never registered: register it with its hosts.

The Leak check under Settings › Silvertrail › Tools scans pages in the admin's browser and names what runs without consent.
