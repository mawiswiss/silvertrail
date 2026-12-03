Silvertrail's floating button, rendered by core from `templates/reopen-button.php`. Use it when the page has no link to `#silvertrail`. `data-silvertrail-reopen="auto"` hides it on pages with such a link, `"always"` shows it everywhere.

```html
<button
	type="button"
	class="silvertrail-reopen silvertrail-reopen--left has-background has-text-color"
	data-silvertrail-open
	data-silvertrail-reopen="auto"
	data-silvertrail-appearance="light"
	aria-label="Datenschutz-Einstellungen"
	hidden
>
	<svg viewbox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-4.6-4.2A4 4 0 0 1 12 2Zm-3.5 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm7 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm-6 2a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"></path></svg></button>
```
