<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Silvertrail\Core\Design;
use Silvertrail\Core\Settings;

/**
 * The brief an agent gets to write the site's stylesheet: the shared brief, worded for Kirby, and this site's facts.
 */
final class StylingBrief {

	public const FILE = 'silvertrail.css';

	/**
	 * The shared brief speaks of WordPress themes. A test fails when its wording changes under these.
	 */
	public const WORDING = array(
		'`silvertrail/silvertrail.css`'                    => '`site/silvertrail/silvertrail.css`',
		'/* silvertrail/silvertrail.css */'                => '/* site/silvertrail/silvertrail.css */',
		'a cookie consent banner for WordPress'            => 'a cookie consent banner for Kirby',
		'takes its colours, corners and buttons from the theme' => 'takes its colours, corners and buttons from the site\'s design tokens',
		"Use the theme's presets, `var(--wp--preset--color--<slug>)` and `var(--wp--preset--font-family--<slug>)`." => "Use the site's own custom properties and fonts.",
		'against themes that restyle every button'         => 'against site styles that restyle every button',
	);

	public function __construct( private readonly KirbyHost $host, private readonly Output $output ) {
	}

	public function text(): string {
		return $this->brief() . "\n\n" . $this->site() . "\n\n## What I want\n\n";
	}

	public function brief(): string {
		$text  = (string) file_get_contents( dirname( __DIR__ ) . '/docs/styling.md' );
		$start = strpos( $text, '## Brief for the AI' );
		return false === $start ? '' : strtr( trim( substr( $text, $start ) ), self::WORDING );
	}

	private function site(): string {
		$settings = Settings::all();
		$lines    = array(
			'## This site',
			'',
			'- CMS: Kirby',
			'- Position: ' . match ( $settings['layout'] ) {
				'box'   => 'box in the corner',
				'bar'   => "bar across the {$settings['bar_position']}",
				default => 'centred',
			} . ', appearance: ' . $this->output->appearance(),
			'never' === $settings['floating_button']
				? '- Floating button: off, so `.silvertrail-reopen` needs no rules.'
				: "- Floating button: on, in the bottom {$settings['floating_position']} corner (`.silvertrail-reopen--{$settings['floating_position']}`), " . ( 'always' === $settings['floating_button'] ? 'on every page' : 'on pages without a link to `#silvertrail`' ) . '. Style it with the banner.',
		);

		$tokens = array();
		foreach ( Design::finish( array(), array(), $this->output->appearance() )[0] as $key => $value ) {
			$tokens[] = "--silvertrail-{$key}: {$value}";
		}
		if ( $settings['load_css'] && array() !== $tokens ) {
			$lines[] = '- Tokens from the design option: `' . implode( '; ', $tokens ) . '`';
		}

		$file    = $this->host->file( array( self::FILE ) );
		$current = '' === $file ? '' : trim( (string) file_get_contents( $file ) );
		$lines[] = '' === $current ? '- The site has no site/silvertrail/silvertrail.css yet.' : "- The site's current file:\n\n```css\n{$current}\n```";
		if ( ! $settings['load_css'] ) {
			$lines[] = "- The default styles are off, so your file is the whole stylesheet. Start from the defaults:\n\n```css\n" . trim( (string) file_get_contents( dirname( __DIR__ ) . '/assets/silvertrail.css' ) ) . "\n```";
		}
		return implode( "\n", $lines );
	}
}
