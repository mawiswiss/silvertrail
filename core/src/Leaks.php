<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * What a page's markup loads from other hosts before anyone agrees. It reads the HTML only,
 * so whatever a script loads once it runs stays out of sight. The Leak check in a browser sees that.
 */
final class Leaks {

	private const SOURCES = array(
		'script' => 'src',
		'iframe' => 'src',
		'link'   => 'href',
		'img'    => 'src',
		'source' => 'src',
		'video'  => 'src',
		'audio'  => 'src',
		'embed'  => 'src',
		'object' => 'data',
	);

	private const LINKS = array( 'stylesheet', 'preload', 'modulepreload', 'prefetch', 'preconnect', 'dns-prefetch', 'icon' );

	private const SCRIPT_TYPES = array( '', 'text/javascript', 'application/javascript', 'module' );

	/**
	 * @return list<array{tag: string, host: string, service: string|null}>
	 */
	public static function html( string $html, string $own_host ): array {
		$own   = self::bare( $own_host );
		$found = array();
		preg_match_all( '#<(' . implode( '|', array_keys( self::SOURCES ) ) . ')\b[^>]*>#i', self::visible( $html ), $tags, PREG_SET_ORDER );
		foreach ( $tags as $tag ) {
			$name       = strtolower( $tag[1] );
			$attributes = Gate::attributes( $tag[0] );
			if ( 'script' === $name && ! in_array( strtolower( trim( $attributes['type'] ?? '' ) ), self::SCRIPT_TYPES, true ) ) {
				continue;
			}
			if ( 'link' === $name && array() === array_intersect( explode( ' ', strtolower( (string) preg_replace( '/\s+/', ' ', $attributes['rel'] ?? '' ) ) ), self::LINKS ) ) {
				continue;
			}
			$urls = array( $attributes[ self::SOURCES[ $name ] ] ?? '' );
			if ( isset( $attributes['srcset'] ) ) {
				$urls[] = (string) strtok( trim( $attributes['srcset'] ), ' ,' );
			}
			foreach ( $urls as $url ) {
				$host = self::bare( (string) Core::host()->url_part( str_starts_with( $url, '//' ) ? 'https:' . $url : $url, PHP_URL_HOST ) );
				if ( '' === $host || $host === $own || str_ends_with( $host, '.' . $own ) ) {
					continue;
				}
				$found[ $name . ' ' . $host ] = array(
					'tag'     => $name,
					'host'    => $host,
					'service' => Config::service_for_url( $url ),
				);
			}
		}
		return array_values( $found );
	}

	/**
	 * The markup a browser acts on at once: without comments, templates, noscript, textareas and script bodies.
	 */
	private static function visible( string $html ): string {
		$out = '';
		$at  = 0;
		while ( 1 === preg_match( '#<!--|<(script|template|noscript|textarea)\b[^>]*>#i', $html, $found, PREG_OFFSET_CAPTURE, $at ) ) {
			$start = $found[0][1];
			$tag   = strtolower( $found[1][0] ?? '' );
			$close = '' === $tag ? strpos( $html, '-->', $start ) : stripos( $html, '</' . $tag, $start );
			$end   = false === $close ? strlen( $html ) : ( '' === $tag ? $close + 3 : (int) strpos( $html, '>', $close ) + 1 );
			$out  .= substr( $html, $at, $start - $at ) . ( 'script' === $tag ? $found[0][0] : '' );
			$at    = max( $end, $start + 1 );
		}
		return $out . substr( $html, $at );
	}

	private static function bare( string $host ): string {
		return (string) preg_replace( '/^www\./', '', strtolower( $host ) );
	}
}
