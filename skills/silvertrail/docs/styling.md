# Style the banner

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

The banner takes its colours, corners and buttons from the `--silvertrail-*` custom properties, which the site's own CSS sets. For anything beyond that, let an AI assistant write the rules.

The last section of this file is the brief for that assistant.

## From the theme

An HTML page has no theme for Silvertrail to read, so the site's CSS sets the values, as below. `data-silvertrail-appearance` on the banner and the placeholders picks the light or the dark defaults.

## Single values

Set the custom properties in the site's CSS after `silvertrail/silvertrail.css`, with the selectors it uses, so they win for both appearances:

```css
.silvertrail,
.silvertrail-embed,
.silvertrail-reopen {
	--silvertrail-accent: #c62828;
	--silvertrail-radius: 0.25rem;
}
```

The values are `background`, `text`, `muted`, `line`, `accent`, `on-accent`, `radius`, `button-padding` and `button-weight`, each a `--silvertrail-<key>` custom property.

## Your own stylesheet

`silvertrail/silvertrail.css` is Silvertrail's own stylesheet, so put your rules into the site's CSS after it, where a rule with the same selector wins. Leave that file as it is, because `npx @mawiswiss/silvertrail update` overwrites it.

An AI assistant writes these rules best:

1. Copy the brief at the end of this page into an AI assistant, or let a coding agent read this file, and describe the look you want, or add a screenshot of the site.
2. The assistant answers with one CSS block. Add it to the site's CSS after `silvertrail/silvertrail.css`.
3. Check the centred banner, the box and the bar at the top and the bottom, with and without a required choice, the preferences view behind Choose, every appearance, an embed placeholder, the reopen button, a 320px wide screen and the keyboard. `npx @mawiswiss/silvertrail validate` should report no new issue.

## Templates

The markup is in the page already, so change it there.

Keep every `data-silvertrail-*` attribute, because the script finds the parts through them. Keep `has-background has-text-color` on every button too, because some themes colour every other button with their own. The embed's placeholder also keeps its empty `<template>`, which Silvertrail fills with the embed. Silvertrail writes the embed's size into the `style` attribute of the element with `data-silvertrail-embed`, as `--silvertrail-embed-width`, `--silvertrail-embed-height` and `--silvertrail-embed-ratio`. [Embeds](services.md#the-placeholders-size) shows where it comes from.

## Brief for the AI

You write `silvertrail/silvertrail.css` for Silvertrail, a cookie consent banner for WordPress. The banner already takes its colours, corners and buttons from the theme, so change only what the site owner asks for.

Reply with the complete file in one `css` code block that starts with `/* silvertrail/silvertrail.css */`, and nothing else. If the site already has the file, return all of it with your changes.

### Tokens

Set tokens first, on `.silvertrail, .silvertrail-embed, .silvertrail-reopen`. Write rules only for what no token covers.

- `--silvertrail-background`, `--silvertrail-text`: the banner, the embed placeholder and the reopen button
- `--silvertrail-muted`, `--silvertrail-line`: secondary text and borders, mixed from text and background
- `--silvertrail-accent`, `--silvertrail-on-accent`: buttons and their labels, switches, focus outlines
- `--silvertrail-radius`, `--silvertrail-button-padding`, `--silvertrail-button-weight`: corners and buttons
- `--silvertrail-width`, `--silvertrail-gutter`: width and inner padding of `.silvertrail`

### Classes

```
.silvertrail                        <dialog>, plus .silvertrail--modal (centred), .silvertrail--box (corner), or .silvertrail--bar with .silvertrail--top or .silvertrail--bottom
  .silvertrail__inner
    .silvertrail__title
    .silvertrail__view              entrance view, then the preferences view
      .silvertrail__text
      .silvertrail__note
      .silvertrail__groups > .silvertrail__group
        .silvertrail__switch > input + .silvertrail__group-name
        .silvertrail__group-text
        .silvertrail__details > summary + .silvertrail__services > .silvertrail__service
          .silvertrail__switch > input + .silvertrail__service-name
          .silvertrail__info        <dl>
      .silvertrail__link.silvertrail__save
      .silvertrail__trail > .silvertrail__trail-title + .silvertrail__trail-list (or .silvertrail__trail-none), again for what it held back
    .silvertrail__footer > .silvertrail__actions
      .silvertrail__button          Accept all
      .silvertrail__button          Only essential
      .silvertrail__link            Choose
    .silvertrail__legal > a
  .silvertrail__close
.silvertrail-embed > .silvertrail-embed__inner > .silvertrail-embed__text, .silvertrail-embed__button, .silvertrail-embed__remember, .silvertrail-embed__actions > .silvertrail-embed__action
.silvertrail-reopen                  floating button, plus .silvertrail-reopen--left or .silvertrail-reopen--right
```

### Rules

- Accept all and Only essential must look identical. Style both through `.silvertrail__button`, and never tell them apart with `[data-silvertrail-action]`, an ID, `:first-child`, `:nth-child()` or `order`.
- Select only these classes, plus `[data-silvertrail-appearance="light|dark"]` to scope colours to the appearance the site owner picked.
- Load nothing: no `@import`, no `@font-face`, no `url()`. A consent banner must not contact anyone before a choice. Use the theme's presets, `var(--wp--preset--color--<slug>)` and `var(--wp--preset--font-family--<slug>)`.
- Contrast meets WCAG AA: 4.5:1 for text and button labels, 3:1 for borders and focus outlines. Keep every focus outline visible.
- Never hide, fade or clip content, and keep text at 0.875rem or larger. When you set `display` on a class, also set `[hidden] { display: none }` for it.
- Keep `display`, `position` and `z-index` of `.silvertrail`, `.silvertrail--box`, `.silvertrail--bar` and `.silvertrail-reopen`. Move the box or the reopen button with `inset`.
- Below 30rem the defaults dock `.silvertrail` to the bottom edge at full width with `inset: auto 0 0; width: 100%; max-width: none; margin: 0`, round only its top corners and set the gutter to `1rem`. The bar's entrance view keeps its own edge. The buttons take a row each, and `.silvertrail__save` the full width. The chevron of `.silvertrail__details summary` moves under the checkbox, and the service cards below it take the full width. `.silvertrail__info` stacks each label above its value. Repeat any change to these inside `@media (max-width: 30rem)`.
- The bar's entrance view lays out `.silvertrail__inner` as a grid with the areas `title`, `text`, `choose`, `legal`, `accept` and `reject`, and sets `.silvertrail__footer` and `.silvertrail__actions` to `display: contents`. From 48rem the buttons sit on the right. Its preferences view is the same card as the other layouts. Keep these rules when you restyle the bar.
- `.silvertrail-embed` takes the size of its embed from `--silvertrail-embed-width`, `--silvertrail-embed-height` and `--silvertrail-embed-ratio`, which Silvertrail sets on each placeholder. Keep `box-sizing: border-box; width: min(var(--silvertrail-embed-width, 100%), 100%); min-height: var(--silvertrail-embed-height, 0); aspect-ratio: var(--silvertrail-embed-ratio, 16 / 9)` on it, so the page does not move when an embed loads.
- A few defaults pair a class with an element, such as `.silvertrail a`, `.silvertrail__switch input[type="checkbox"]` and `.silvertrail__details summary`. Override them with the same selector.
- The marker of `.silvertrail__details summary` is its `::before`, a chevron drawn with borders in `currentColor`. On hover, buttons mix 15% of `--silvertrail-on-accent` into the accent, and links, `.silvertrail__link` and `.silvertrail-embed__action` thicken their underline. `.silvertrail__save` is an outlined button. Hover and press take the button colours from the tokens again, against themes that restyle every button, so change button colours through the tokens.
- Put motion inside `@media (prefers-reduced-motion: no-preference)`. Never use `!important`.
