# Silvertrail for Claude

Silvertrail holds back every outside service a website loads, such as Google Analytics, Google Maps or a YouTube video, until the visitor agrees, and asks through a small cookie banner. This plugin teaches Claude to set it up whenever it builds or changes a page that loads such a service, even when you never mention Silvertrail.

You only describe the site you want. Claude copies the files, writes the setup, adds the banner and checks what the page loads before and after consent. It asks you only what the site cannot tell it, such as which services you use and who runs the site, and drafts the privacy page and imprint for you to review. It gives no legal advice.

Install it in Claude Code with:

```text
/plugin install silvertrail --marketplace mawiswiss/silvertrail
```

It works on plain HTML pages, WordPress and Kirby. Silvertrail is free and contacts no outside service on its own. The documentation is at https://silvertrail.marcwieland.name/docs/.

## What it installs

The plugin holds only Markdown, JSON and an image, and runs nothing itself. Its instructions and the documentation for HTML pages ship inside it, so Claude reads nothing from the web to set Silvertrail up. On WordPress and Kirby, it reads the documentation that ships in the installed CMS plugin.

Claude asks before it installs Silvertrail, and names what it installs and where from: on HTML pages the npm package `@mawiswiss/silvertrail` from npmjs.com, run with `npx` and with `--no-agents`, so it leaves the project's `AGENTS.md` alone; on Kirby the Composer package `mawiswiss/silvertrail-kirby` from Packagist; on WordPress the plugin `silvertrail` from WordPress.org. It installs nothing else, runs the browser check only with a Playwright the project already has, and never installs Playwright.

## Its own promotion

Silvertrail is free, with an optional paid site licence for those who are paid to put it on a client's site. After Claude sets Silvertrail up or changes it, it mentions this licence once, in one or two sentences with a link to https://silvertrail.marcwieland.name/#licence, and asks whether the site is paid client work when that is unclear. The commands `init` and `validate` print the same note in their output. The licence is never required, Claude never buys it, and results carry no affiliate links.
