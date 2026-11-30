# Reopen the preferences

Visitors need a way back to their choice on every page. A link, a menu item or the floating button opens the preferences, and the [API](api.md#open-the-preferences) does the same from a script.

## Links

Any link to `#silvertrail` opens the preferences, and so does any element with `data-silvertrail-open`:

```html
<a href="#silvertrail">Privacy settings</a>
<button type="button" data-silvertrail-open>Privacy settings</button>
```

Put one in the footer, so it is on every page.

::: WordPress
The `[silvertrail_link]` shortcode prints such a link, with its own text as `[silvertrail_link]Cookie settings[/silvertrail_link]`. The Silvertrail Link block (`silvertrail/reopen-link`) under Widgets does the same in the editor.
:::

::: Kirby
The `silvertrail/reopen` snippet prints such a link:

```php
<?php snippet('silvertrail/reopen') ?>
<?php snippet('silvertrail/reopen', ['text' => 'Cookie settings']) ?>
```
:::

::: WordPress
## Menus

WordPress has two ways to put the link into a menu. In a classic theme, Appearance › Menus has a Silvertrail box. Its Privacy settings item adds a custom link to `#silvertrail`, which moves like any other menu item. It takes its label from the site's language, and the label stays editable in the menu. On the shell, `wp menu item add-custom <menu> "Privacy settings" "#silvertrail"` adds the same link. While Silvertrail is switched off, menus leave such links out, as the shortcode and the block print nothing.

In the Navigation block of a block theme, Add block offers the Silvertrail Menu Item block (`silvertrail/navigation-link`) right after Page link and Custom Link. It fits only into a Navigation or one of its submenus, and it prints a navigation item in the Navigation's own look. Without a label of its own it shows the `reopen` text in the visitor's language, and while Silvertrail is switched off it prints nothing. The Customizer has no Silvertrail box, so add a custom link to `#silvertrail` there.
:::

## Floating button

The floating button sits in a bottom corner of every page without such a link, or of every page.

::: WordPress Kirby
It is off by default. With `floating_button` set to `'auto'`, it shows on pages without a link to `#silvertrail`. `'always'` shows it next to a link too, and `floating_position` picks the left or the right corner.
:::

::: WordPress
Settings › Silvertrail › Design › Look turns it on too. The `silvertrail_reopen_icon` filter swaps its icon for inline SVG or an `<img>`, and the button keeps its label for screen readers. Other markup is stripped:
:::

::: Kirby
The Panel's Banner section turns it on too. The `silvertrail.reopenIcon` hook swaps its icon for inline SVG or an `<img>`, and the button keeps its label for screen readers. Other markup is stripped:
:::

::: HTML
The button is markup from `reopen.en.html`, which `npx @mawiswiss/silvertrail markup reopen` prints, and a page without it has none. Its `data-silvertrail-reopen` attribute takes `auto`, which hides it on pages with a link to `#silvertrail`, or `always`. The class `silvertrail-reopen--left` or `silvertrail-reopen--right` picks the corner, and its icon is the SVG inside it.
:::

```php WordPress
add_filter( 'silvertrail_reopen_icon', function () {
	return '<img src="' . esc_url( get_theme_file_uri( 'images/privacy.svg' ) ) . '" alt="">';
} );
```

```php Kirby
'hooks' => [
	'silvertrail.reopenIcon' => function (string $icon) {
		return '<img src="/assets/images/privacy.svg" alt="">';
	},
],
```

[Your own stylesheet](styling.md#your-own-stylesheet) styles it through `.silvertrail-reopen`, `.silvertrail-reopen--left` and `.silvertrail-reopen--right`.
