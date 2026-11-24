<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

use Closure;

/**
 * Turns a finished page into one that loads nothing before consent and carries the banner,
 * for a host that cannot print into the page while it is built.
 */
final class Page {

	/**
	 * The site's own stylesheet, which the host's file() finds. It is printed inline after the defaults.
	 */
	public const CSS = 'silvertrail.css';

	/**
	 * @param Closure(string): string $asset The URL of one of Silvertrail's files, such as silvertrail.js.
	 * @param string                  $record Where the script sends consent records.
	 * @param string                  $imprint The imprint's URL, or ''.
	 */
	public function __construct(
		private readonly Closure $asset,
		private readonly string $record,
		private readonly string $imprint,
	) {
	}

	/**
	 * Every HTML response is gated. Only a whole document, one with an html or body tag, gets the banner.
	 * The Leak check sees the page as it would be with Silvertrail on.
	 */
	public function html( string $html ): string {
		if ( ! Settings::get( 'enabled' ) && ! Core::host()->scanning() ) {
			return $html;
		}
		$appearance = Design::appearance();
		$html       = Gate::html( $html, $appearance );
		if ( 1 !== preg_match( '#<(html|body)\b#i', $html ) ) {
			return $html;
		}
		$head = self::head_end( $html );
		$html = substr_replace( $html, $this->head(), $head, 0 );
		$html = self::before_scripts( $html, $head, self::consent_mode() );
		$body = strripos( $html, '</body>' );
		return substr_replace( $html, $this->banner( $appearance ), false === $body ? strlen( $html ) : $body, 0 );
	}

	private function head(): string {
		$host = Core::host();
		$html = '';
		foreach ( WebMcp::tokens() as $token ) {
			$html .= '<meta http-equiv="origin-trial" content="' . $host->attr( $token ) . '">';
		}
		if ( Settings::get( 'load_css' ) ) {
			$html  .= '<link rel="stylesheet" href="' . $host->attr( $this->asset( 'silvertrail.css' ) ) . '">';
			$design = Design::css();
			$html  .= '' === $design ? '' : '<style id="silvertrail-design">' . $design . '</style>';
		}
		$own = $host->file( array( self::CSS ) );
		if ( '' !== $own ) {
			$html .= '<style id="silvertrail-site">' . str_replace( '</', '<\\/', (string) file_get_contents( $own ) ) . '</style>';
		}
		$webmcp = Settings::get( 'webmcp' ) ? $this->asset( 'webmcp.js' ) : '';
		$scan   = $host->scanning();
		$record = Records::listening() && ! $scan ? $this->record : '';
		$html  .= '<script>window.silvertrailConfig = ' . json_encode( Payload::data( array(), $webmcp, $record, Records::enabled() && ! $scan ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';</script>';
		$html  .= '<script src="' . $host->attr( $this->asset( 'silvertrail.js' ) ) . '" defer></script>';
		foreach ( Tags::all() as $tag ) {
			$attributes = $tag['attributes'] + ( '' === $tag['src'] ? array() : array( 'src' => $tag['src'] ) );
			$html      .= '<script';
			foreach ( $attributes as $name => $value ) {
				$html .= ' ' . $name . '="' . $host->attr( $value ) . '"';
			}
			$html .= '>' . $tag['code'] . '</script>';
		}
		return $html;
	}

	private function banner( string $appearance ): string {
		$host   = Core::host();
		$html   = $host->render( 'banner', Banner::args( $appearance, $this->imprint ) );
		$button = Reopen::button( $appearance );
		return null === $button ? $html : $html . $host->render( 'reopen-button', $button );
	}

	private function asset( string $file ): string {
		return ( $this->asset )( $file );
	}

	private static function consent_mode(): string {
		$code = ConsentMode::script();
		return '' === $code ? '' : '<script id="silvertrail-consent-mode">' . $code . '</script>';
	}

	/**
	 * The end of the head, or where the body starts when the template leaves out </head>.
	 */
	private static function head_end( string $html ): int {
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
	private static function before_scripts( string $html, int $head, string $insert ): string {
		$script = stripos( substr( $html, 0, $head ), '<script' );
		return '' === $insert ? $html : substr_replace( $html, $insert, false === $script ? $head : $script, 0 );
	}
}
