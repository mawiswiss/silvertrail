<?php
/**
 * The Leak check page. The markup is what assets/scan.js expects in the WordPress admin.
 *
 * @var array{data: array<string, mixed>, host: \Silvertrail\Kirby\KirbyHost, home: string, panel: string, styles: list<string>, script: list<string>, theme: string} $view
 */

$h = $view['host'];
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title>Leak check · Silvertrail</title>
	<?php foreach ( $view['styles'] as $style ) : ?>
		<link rel="stylesheet" href="<?= $h->attr( $style ) ?>">
	<?php endforeach ?>
</head>
<body class="k-panel silvertrail-leak-check" data-theme="light">
	<script>
		{
			const theme = localStorage.getItem('kirby$theme') ?? <?= json_encode( $view['theme'] ) ?>;
			document.body.dataset.theme = theme === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : theme;
		}
	</script>
	<main>
		<a class="k-button" data-variant="dimmed" data-size="sm" data-has-text="true" href="<?= $h->url( $view['panel'] ) ?>"><span class="k-button-text">‹ Back to the Panel</span></a>
		<section id="silvertrail-scan" class="silvertrail-section">
			<header class="k-header">
				<h1 class="k-header-title">Leak check</h1>
			</header>
			<p class="k-text">Opens each page as a first-time visitor, declines, agrees to each service on its own and loads the page again. Lists what runs without consent, what starts only after a reload, and what to do about each.</p>
			<noscript><p class="k-text">The check runs in this browser and needs JavaScript.</p></noscript>
			<div class="silvertrail-leak-check__field">
				<label class="k-label" for="silvertrail-scan-urls"><span class="k-label-text">Pages</span></label>
				<textarea id="silvertrail-scan-urls" class="large-text code" rows="3" spellcheck="false" aria-describedby="silvertrail-scan-urls-description"><?= $h->html( $view['home'] ) ?></textarea>
				<p class="k-help k-text" id="silvertrail-scan-urls-description">One address of this site per line. Agreeing counts as one visit in the site’s trackers. Turn off ad blockers in this browser first. They hide requests that real visitors make.</p>
			</div>
			<p class="submit">
				<button type="button" class="k-button" data-variant="filled" data-theme="positive" data-has-text="true" data-silvertrail-scan-run><span class="k-button-text">Scan</span></button>
			</p>
			<div class="silvertrail-scan-stage" data-silvertrail-scan-progress hidden>
				<div class="silvertrail-scan-stage__head">
					<div class="silvertrail-scan-stage__step">
						<p><strong id="silvertrail-scan-step"></strong></p>
						<p class="silvertrail-scan-stage__note" id="silvertrail-scan-note"></p>
					</div>
					<button type="button" class="k-button" data-variant="filled" data-size="sm" data-has-text="true" data-silvertrail-scan-cancel><span class="k-button-text">Cancel</span></button>
				</div>
				<progress value="0" aria-labelledby="silvertrail-scan-step" aria-describedby="silvertrail-scan-note"></progress>
				<div class="silvertrail-scan-stage__bar">
					<p class="silvertrail-scan-stage__where" data-silvertrail-scan-where></p>
					<p class="silvertrail-scan-stage__readonly">Read-only preview</p>
				</div>
				<div class="silvertrail-scan-stage__view" data-silvertrail-scan-view></div>
			</div>
			<div class="silvertrail-scan-result" data-silvertrail-scan-result></div>
		</section>
	</main>
	<script>window.silvertrailScan = <?= json_encode( $view['data'], JSON_HEX_TAG | JSON_HEX_AMP ) ?>;</script>
	<?php foreach ( $view['script'] as $script ) : ?>
		<script src="<?= $h->attr( $script ) ?>"></script>
	<?php endforeach ?>
	<script>
		document.addEventListener('click', (event) => {
			const button = event.target.closest('[data-silvertrail-copy]');
			if (!button) {
				return;
			}
			navigator.clipboard.writeText(document.getElementById(button.dataset.silvertrailCopy).value).then(() => {
				const done = button.parentElement.querySelector('.success');
				done?.classList.remove('hidden');
				setTimeout(() => done?.classList.add('hidden'), 2000);
			});
		});
	</script>
</body>
</html>
