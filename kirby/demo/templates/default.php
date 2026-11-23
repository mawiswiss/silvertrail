<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $page->title()->esc() ?></title>
	<style>
		body { font: 1rem/1.5 system-ui, sans-serif; max-width: 44rem; margin: 2rem auto; padding: 0 1rem; }
		iframe { max-width: 100%; }
	</style>
	<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
	<script data-silvertrail="confetti">confetti({ particleCount: 120, spread: 70, origin: { y: 0.6 } });</script>
</head>
<body>
	<h1><?= $page->title()->esc() ?></h1>
	<?= $page->text()->kirbytext() ?>
	<footer><?php snippet( 'silvertrail/reopen' ); ?></footer>
</body>
</html>
