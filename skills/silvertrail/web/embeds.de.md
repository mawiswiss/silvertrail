Silvertrail's embed placeholders, rendered by core from `templates/embed.php`. The iframe goes inside the `<template>` unchanged, with its own src, size and title.

```html
<!-- youtube -->
<div style="--silvertrail-embed-width:560px;--silvertrail-embed-height:315px;--silvertrail-embed-ratio:auto" class="silvertrail-embed" data-silvertrail-embed="youtube" data-silvertrail-appearance="light">
	<div class="silvertrail-embed__inner">
		<p class="silvertrail-embed__text">Dieser Inhalt stammt von YouTube. Wenn Sie ihn laden, erfährt der Anbieter von Ihrem Besuch.</p>
		<button type="button" class="silvertrail-embed__button has-background has-text-color" data-silvertrail-load>Inhalt laden</button>
		<label class="silvertrail-embed__remember">
			<input type="checkbox" data-silvertrail-remember>
			YouTube immer erlauben		</label>
			</div>
	<template><iframe data-silvertrail-wrapped src="https://www.youtube-nocookie.com/embed/VIDEO_ID" width="560" height="315" title="Video title" allowfullscreen></iframe></template>
</div>


<!-- vimeo -->
<div style="--silvertrail-embed-width:640px;--silvertrail-embed-height:360px;--silvertrail-embed-ratio:auto" class="silvertrail-embed" data-silvertrail-embed="vimeo" data-silvertrail-appearance="light">
	<div class="silvertrail-embed__inner">
		<p class="silvertrail-embed__text">Dieser Inhalt stammt von Vimeo. Wenn Sie ihn laden, erfährt der Anbieter von Ihrem Besuch.</p>
		<button type="button" class="silvertrail-embed__button has-background has-text-color" data-silvertrail-load>Inhalt laden</button>
		<label class="silvertrail-embed__remember">
			<input type="checkbox" data-silvertrail-remember>
			Vimeo immer erlauben		</label>
			</div>
	<template><iframe data-silvertrail-wrapped src="https://player.vimeo.com/video/VIDEO_ID" width="640" height="360" title="Video title" allowfullscreen></iframe></template>
</div>


<!-- google-maps -->
<div style="--silvertrail-embed-width:600px;--silvertrail-embed-height:400px;--silvertrail-embed-ratio:auto" class="silvertrail-embed" data-silvertrail-embed="google-maps" data-silvertrail-appearance="light">
	<div class="silvertrail-embed__inner">
		<p class="silvertrail-embed__text">Dieser Inhalt stammt von Google Maps. Wenn Sie ihn laden, erfährt der Anbieter von Ihrem Besuch.</p>
		<button type="button" class="silvertrail-embed__button has-background has-text-color" data-silvertrail-load>Inhalt laden</button>
		<label class="silvertrail-embed__remember">
			<input type="checkbox" data-silvertrail-remember>
			Google Maps immer erlauben		</label>
			</div>
	<template><iframe data-silvertrail-wrapped src="https://maps.google.com/maps?q=PLACE&amp;output=embed" width="600" height="400" title="Map of PLACE" loading="lazy"></iframe></template>
</div>
```
