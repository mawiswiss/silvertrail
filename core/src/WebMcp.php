<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * WebMCP origin trial tokens. The tools themselves register in assets/webmcp.js.
 */
final class WebMcp {

	/**
	 * Reads the payload without checking the signature, which only the browser can.
	 *
	 * @return array{origin: string, feature: string, expiry: int, subdomains: bool}|null
	 */
	public static function read( string $token ): ?array {
		$raw = base64_decode( $token, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- origin trial tokens are base64.
		if ( false === $raw || strlen( $raw ) < 69 ) {
			return null;
		}
		$length = unpack( 'N', substr( $raw, 65, 4 ) );
		if ( false === $length || strlen( $raw ) < 69 + $length[1] ) {
			return null;
		}
		$payload = json_decode( substr( $raw, 69, $length[1] ), true );
		if ( ! is_array( $payload ) || ! is_string( $payload['origin'] ?? null ) || ! is_string( $payload['feature'] ?? null ) || ! is_int( $payload['expiry'] ?? null ) ) {
			return null;
		}
		return array(
			'origin'     => $payload['origin'],
			'feature'    => $payload['feature'],
			'expiry'     => $payload['expiry'],
			'subdomains' => ! empty( $payload['isSubdomain'] ),
		);
	}

	/**
	 * The tokens to print: those that are unreadable or still valid, for the browser to judge.
	 *
	 * @return list<string>
	 */
	public static function tokens(): array {
		if ( ! Settings::get( 'webmcp' ) ) {
			return array();
		}
		$tokens = array();
		foreach ( (array) Settings::get( 'webmcp_tokens' ) as $token ) {
			$read = self::read( (string) $token );
			if ( null === $read || 0 === $read['expiry'] || $read['expiry'] > time() ) {
				$tokens[] = (string) $token;
			}
		}
		return $tokens;
	}
}
