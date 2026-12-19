# Texts

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

Every word the banner, the placeholders and the floating button show is a text with a key, and a site changes them where its platform keeps them.

## Where texts come from

The banner's texts are part of its markup, so you change them there. `npx @mawiswiss/silvertrail markup banner --lang=de` prints the German banner. The config's `texts` holds only the texts the script shows itself, such as the Trail's, keyed by language code such as `de`.

## Text keys

| Key | English source |
| --- | --- |
| `title` | Privacy settings |
| `intro` | We use cookies and similar technologies. Some are needed for this site to work. Everything else only runs if you agree. |
| `accept_all` | Accept all |
| `reject_all` | Only essential |
| `preferences` | Choose |
| `preferences_intro` | Choose what may run on this site. You can change it at any time. |
| `save` | Save choices |
| `close` | Close |
| `provider` | Provider |
| `purpose` | Purpose |
| `cookies` | Cookies |
| `expiry` | Lifetime |
| `privacy_url` | Privacy policy |
| `privacy_link` | Privacy policy |
| `imprint_link` | Imprint |
| `embed_text` | This content comes from %s. Loading it tells them about your visit. |
| `embed_load` | Load content |
| `embed_remember` | Always allow %s |
| `reopen` | Privacy settings |
| `gpc` | Your browser sends Global Privacy Control, so only essential services run unless you allow more here. |
| `trail_title` | Loaded on this page |
| `trail_held` | Held back on this page |
| `trail_unknown` | not listed here |
| `trail_none` | Nothing from other sites. |

`privacy_url` labels the link in a service's details, and `privacy_link` the site's own privacy policy under the banner. `reopen` is the floating button's label for screen readers.

The services' and groups' own names and descriptions are not texts. They come from the [config](services.md).
