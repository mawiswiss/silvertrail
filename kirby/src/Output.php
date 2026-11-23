<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Silvertrail\Core\Banner;
use Silvertrail\Core\ConsentMode;
use Silvertrail\Core\Design;
use Silvertrail\Core\Gate;
use Silvertrail\Core\Payload;
use Silvertrail\Core\Reopen;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tags;
use Silvertrail\Core\WebMcp;

/**
 * Turns a rendered Kirby page into one that loads nothing before consent and carries the banner.
 */
final class Output {

	public function __construct( private readonly App $kirby, private readonly KirbyHost $host ) {
	}

	/**
	 * Every HTML response is gated. Only a whole document, one with an html or body tag, gets the banner.
	 */
	public function page( string $html ): string {
		if ( ! Settings::get( 'enabled' ) ) {
			return $html;
		}
		$appearance = $this->appearance();
		$html       = Gate::html( $html, $appearance );
		if ( 1 !== preg_match( '#<(html|body)\b#i', $html ) ) {
			return $html;
		}
		$head = $this->head_end( $html );
		$html = substr_replace( $html, $this->head(), $head, 0 );
		$html = $this->before_scripts( $html, $head, $this->consent_mode() );
		$body = strripos( $html, '</body>' );
		return substr_replace( $html, $this->banner( $appearance ), false === $body ? strlen( $html ) : $body, 0 );
	}

	/**
	 * The appearance set in code or the Panel, else the one the design's background makes.
	 */
	public function appearance(): string {
		$appearance = Settings::get( 'appearance' );
		if ( in_array( $appearance, array( 'light', 'dark' ), true ) ) {
			return (string) $appearance;
		}
		return 'dark' === Design::finish( array(), array(), '' )[1] ? 'dark' : 'light';
	}

	private function consent_mode(): string {
		$code = ConsentMode::script();
		return '' === $code ? '' : '<script id="silvertrail-consent-mode">' . $code . '</script>';
	}

	private function head(): string {
		$html = '';
		foreach ( WebMcp::tokens() as $token ) {
			$html .= '<meta http-equiv="origin-trial" content="' . $this->host->attr( $token ) . '">';
		}
		if ( Settings::get( 'load_css' ) ) {
			$html  .= '<link rel="stylesheet" href="' . $this->host->attr( $this->asset( 'silvertrail.css' ) ) . '">';
			$design = Design::css( ...Design::finish( array(), array(), $this->appearance() ) );
			$html  .= '' === $design ? '' : '<style id="silvertrail-design">' . $design . '</style>';
		}
		$own = $this->host->file( array( StylingBrief::FILE ) );
		if ( '' !== $own ) {
			$html .= '<style id="silvertrail-site">' . str_replace( '</', '<\\/', (string) file_get_contents( $own ) ) . '</style>';
		}
		$webmcp = Settings::get( 'webmcp' ) ? $this->asset( 'webmcp.js' ) : '';
		$record = ( new Records( $this->kirby, $this->host ) )->listening() ? rtrim( $this->kirby->url( 'index' ), '/' ) . '/silvertrail/record' : '';
		$html  .= '<script>window.silvertrailConfig = ' . json_encode( Payload::data( array(), $webmcp, $record, Records::enabled() ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';</script>';
		$html .= '<script src="' . $this->host->attr( $this->asset( 'silvertrail.js' ) ) . '" defer></script>';
		foreach ( Tags::all() as $tag ) {
			$attributes = $tag['attributes'] + ( '' === $tag['src'] ? array() : array( 'src' => $tag['src'] ) );
			$html      .= '<script';
			foreach ( $attributes as $name => $value ) {
				$html .= ' ' . $name . '="' . $this->host->attr( $value ) . '"';
			}
			$html .= '>' . $tag['code'] . '</script>';
		}
		return $html;
	}

	private function banner( string $appearance ): string {
		$html   = $this->host->render( 'banner', Banner::args( $appearance, $this->host->imprint_url() ) );
		$button = Reopen::button( $appearance );
		return null === $button ? $html : $html . $this->host->render( 'reopen-button', $button );
	}

	private function asset( string $file ): string {
		return $this->kirby->plugin( KirbyHost::PLUGIN )?->asset( $file )?->url() ?? '';
	}

	/**
	 * The end of the head, or where the body starts when the template leaves out </head>.
	 */
	private function head_end( string $html ): int {
		foreach ( array( '#</head\s*>#i', '#<body\b#i', '#<html\b[^>]*>#i' ) as $index => $pattern ) {
			if ( 1 === preg_match( $pattern, $html, $found, PREG_OFFSET_CAPTURE ) ) {
				return 2 === $index ? $found[0][1] + strlen( $found[0][0] ) : $found[0][1];
			}
		}
		return 0;
	}

	/**
	 * Consent Mode's defaults must reach the dataLayer before any Google tag, and the
	 * charset must stay in the first 1024 bytes, so they go in before the head's first script.
	 */
	private function before_scripts( string $html, int $head, string $insert ): string {
		$script = stripos( substr( $html, 0, $head ), '<script' );
		return '' === $insert ? $html : substr_replace( $html, $insert, false === $script ? $head : $script, 0 );
	}
}
