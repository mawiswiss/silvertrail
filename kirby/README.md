# Silvertrail for Kirby

A consent and cookie banner for Kirby 5, built for developers and AI agents. Silvertrail holds back each tracker, script and embed until the visitor agrees, and passes the choice on to Google Consent Mode and to the site's own code. It is the same core as [Silvertrail for WordPress](https://wordpress.org/plugins/silvertrail/).

## Install

Download `silvertrail-kirby.zip` from a `kirby-` release on [GitHub](https://github.com/mawiswiss/silvertrail/releases) and unpack it to `site/plugins`, or:

```bash
composer require mawiswiss/silvertrail-kirby
```

YouTube, Vimeo and Google Maps embeds are blocked from then on, and every page gets the banner. The templates need no change.

## Configure

```php
// site/config/config.php
return [
	'mawiswiss.silvertrail' => [
		'privacy'  => 'privacy',
		'services' => [
			'google-analytics' => ['tag_id' => 'G-XXXXXXXXXX'],
		],
	],
];
```

Put `<?php snippet('silvertrail/reopen') ?>` in the footer, so visitors can change their choice. Run `kirby silvertrail:validate` to check the config.

The [documentation](https://silvertrail.marcwieland.name/docs/kirby/) covers every option, the hooks and how scripts and embeds are held back.

## Free, with an honour licence

Silvertrail is free. When you are paid to put it on a client's site, consider supporting its development with a site licence at https://marcwieland.name/support/: 29 a year per site, or 199 a year for an agency with any number of sites, in dollars or euros. Nothing checks whether you bought one.

MIT licensed.
