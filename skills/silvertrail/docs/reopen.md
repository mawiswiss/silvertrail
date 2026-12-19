# Reopen the preferences

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

Visitors need a way back to their choice on every page. A link, a menu item or the floating button opens the preferences, and the [API](api.md#open-the-preferences) does the same from a script.

## Links

Any link to `#silvertrail` opens the preferences, and so does any element with `data-silvertrail-open`:

```html
<a href="#silvertrail">Privacy settings</a>
<button type="button" data-silvertrail-open>Privacy settings</button>
```

Put one in the footer, so it is on every page.

## Floating button

The floating button sits in a bottom corner of every page without such a link, or of every page.

The button is markup from `reopen.en.html`, which `npx @mawiswiss/silvertrail markup reopen` prints, and a page without it has none. Its `data-silvertrail-reopen` attribute takes `auto`, which hides it on pages with a link to `#silvertrail`, or `always`. The class `silvertrail-reopen--left` or `silvertrail-reopen--right` picks the corner, and its icon is the SVG inside it.

[Your own stylesheet](styling.md#your-own-stylesheet) styles it through `.silvertrail-reopen`, `.silvertrail-reopen--left` and `.silvertrail-reopen--right`.
