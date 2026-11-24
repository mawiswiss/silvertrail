<?php
/**
 * Renders the markup a page without a CMS carries, through core and the shared templates, into
 * skills/silvertrail/web: the banner with every preset, the embed placeholders and the floating button,
 * in English and German. An agent copies them and keeps only the services the page uses.
 *
 * Usage: php scripts/build-web-reference.php [folder]
 *
 * @package Silvertrail
 */

declare(strict_types=1);

use Silvertrail\Core\Banner;
use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Gate;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Reopen;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tests\FakeHost;
use Silvertrail\Core\Texts;

require dirname( __DIR__ ) . '/core/tests/bootstrap.php';

$root = dirname( __DIR__ );
$out  = $argv[1] ?? "{$root}/skills/silvertrail/web";
$host = new FakeHost();
$host->translations['de'] = require "{$root}/core/translations/de.php";
$host->privacy                     = '/privacy.html';
$host->options[ Settings::OPTION ] = array( 'floating_button' => 'auto' );
Core::boot( $host );
$services                          = array();
foreach ( Presets::all() as $id => $preset ) {
	$services[ $id ] = isset( $preset['tag_id'] ) ? array( 'tag_id' => $preset['tag_id']['example'] ) : array();
}
$host->config = array(
	'services' => $services + array(
		'hubspot' => array(
			'group'       => 'marketing',
			'name'        => 'HubSpot',
			'provider'    => 'HubSpot, Inc.',
			'purpose'     => 'Tracks form conversions.',
			'privacy_url' => 'https://legal.hubspot.com/privacy-policy',
			'hosts'       => array( 'js.hs-scripts.com' ),
		),
	),
);

$embeds = array(
	'youtube'     => '<iframe src="https://www.youtube-nocookie.com/embed/VIDEO_ID" width="560" height="315" title="Video title" allowfullscreen></iframe>',
	'vimeo'       => '<iframe src="https://player.vimeo.com/video/VIDEO_ID" width="640" height="360" title="Video title" allowfullscreen></iframe>',
	'google-maps' => '<iframe src="https://maps.google.com/maps?q=PLACE&amp;output=embed" width="600" height="400" title="Map of PLACE" loading="lazy"></iframe>',
);

$files = array();
foreach ( array( 'en', 'de' ) as $locale ) {
	$host->current_locale = $locale;
	Config::reset();
	Texts::reset();
	$banner   = $host->render( 'banner', Banner::args( 'light', '/imprint.html' ) );
	$placed   = '';
	$reopen   = Reopen::button( 'light' );
	$floating = null === $reopen ? '' : $host->render( 'reopen-button', $reopen );
	foreach ( $embeds as $id => $iframe ) {
		$placed .= "<!-- {$id} -->\n" . Gate::wrap( $iframe, $id, 'light' ) . "\n\n";
	}
	$files[ "banner.{$locale}.html" ] = "<!-- Silvertrail's banner, rendered by core from templates/banner.php with every preset and one service of your own, HubSpot. Keep the services the page's config has, delete the others and any group left empty, and copy a service's <li> for one of your own. Point the privacy and imprint links at the site's own pages, and delete the imprint link on a site without one. Keep every data-silvertrail-* attribute. -->\n" . trim( $banner ) . "\n";
	$files[ "embeds.{$locale}.html" ] = "<!-- Silvertrail's embed placeholders, rendered by core from templates/embed.php. The iframe goes inside the <template> unchanged, with its own src, size and title. -->\n\n" . $placed;
	$files[ "reopen.{$locale}.html" ] = "<!-- Silvertrail's floating button, rendered by core from templates/reopen-button.php. Use it when the page has no link to #silvertrail. data-silvertrail-reopen=\"auto\" hides it on pages with such a link, \"always\" shows it everywhere. -->\n" . trim( $floating ) . "\n";
}

if ( ! is_dir( $out ) ) {
	mkdir( $out, 0777, true );
}
foreach ( $files as $name => $html ) {
	file_put_contents( "{$out}/{$name}", $html );
}
echo 'Wrote ' . count( $files ) . " files to {$out}\n";
