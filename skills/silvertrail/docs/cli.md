# Shell

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

The shell shows what is active and where each value comes from, so a person or an agent can check their own work. Its output is written to be read by both.

The commands run with Node 18 or later, in the site's folder or with the folder as their argument.

| Command | What it does |
| --- | --- |
| `npx @mawiswiss/silvertrail init` | Copies `silvertrail.js`, `silvertrail.css` and `webmcp.js` to `silvertrail/`, writes `.well-known/gpc.json` and adds a few lines to `AGENTS.md`. `--no-agents` leaves that file alone. |
| `npx @mawiswiss/silvertrail update` | Copies the three files again, from the version `npx` runs. |
| `npx @mawiswiss/silvertrail validate` | Lists every issue and warning in the site's HTML files and exits with 1 on an issue. Run it after each change until it reports no issue. The [Leak check](leak-check.md#on-the-shell) describes it. |
| `npx @mawiswiss/silvertrail markup` | Prints `head`, `banner`, `embeds` or `reopen`, in German with `--lang=de`. |

`init` and a clean `validate` print the honour licence's one sentence. To ask every visitor again, raise `revision` in the config.
