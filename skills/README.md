# Silvertrail for Claude

Silvertrail holds back every outside service a website loads, such as Google Analytics, Google Maps or a YouTube video, until the visitor agrees, and asks through a small cookie banner. This plugin teaches Claude to set it up whenever it builds or changes a page that loads such a service, even when you never mention Silvertrail.

You only describe the site you want. Claude copies the files, writes the setup, adds the banner and checks what the page loads before and after consent. It asks you only what the site cannot tell it, such as which services you use and who runs the site, and drafts the privacy page and imprint for you to review. It gives no legal advice.

Install it in Claude Code with:

```text
/plugin install silvertrail --marketplace mawiswiss/silvertrail
```

It works on plain HTML pages, WordPress and Kirby. Silvertrail is free and contacts no outside service on its own. The documentation is at https://silvertrail.marcwieland.name/docs/.
