<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * The banner's design tokens as custom properties, and the colour maths behind them.
 */
final class Design {

	public const TOKENS = array( 'background', 'text', 'muted', 'line', 'accent', 'on-accent', 'radius', 'button-padding', 'button-weight' );

	/**
	 * The tokens after the config file and the silvertrail_design filter, with a readable text on the accent, and the scheme they make.
	 *
	 * @param array<string, string> $tokens   The host's own values, as CSS.
	 * @param array<string, string> $resolved The same values as colours, where the host knows them.
	 * @return array{0: array<string, string>, 1: string}
	 */
	public static function finish( array $tokens, array $resolved, string $mode ): array {
		$filtered = Core::host()->filter( 'silvertrail_design', array_replace( $tokens, self::valid( Core::configured( 'design' ) ) ), $mode );
		$filtered = self::valid( is_array( $filtered ) ? $filtered : array() );
		$changed  = static fn( string $key ): bool => ( $filtered[ $key ] ?? '' ) !== ( $tokens[ $key ] ?? '' );

		$accent = self::luminance( $filtered['accent'] ?? '' );
		if ( $changed( 'accent' ) && ! $changed( 'on-accent' ) && null !== $accent ) {
			$filtered['on-accent'] = $accent > 0.179 ? '#111111' : '#ffffff';
		}
		if ( ( $changed( 'text' ) || $changed( 'background' ) ) && ! $changed( 'muted' ) ) {
			unset( $filtered['muted'] );
		}

		$background = self::luminance( $filtered['background'] ?? '' );
		if ( null === $background && ! $changed( 'background' ) ) {
			$background = self::luminance( $resolved['background'] ?? '' );
		}
		$scheme = null === $background ? '' : ( $background > 0.179 ? 'light' : 'dark' );
		return array( $filtered, $scheme );
	}

	/**
	 * @param array<string, string> $tokens
	 */
	public static function css( array $tokens, string $scheme ): string {
		$rules = array();
		foreach ( $tokens as $key => $value ) {
			$rules[] = "--silvertrail-{$key}:{$value}";
		}
		if ( '' !== $scheme ) {
			$rules[] = "color-scheme:{$scheme}";
		}
		return array() === $rules ? '' : '.silvertrail,.silvertrail-embed,.silvertrail-reopen{' . implode( ';', $rules ) . '}';
	}

	/**
	 * @param array<string, string> $values
	 */
	public static function own( array $values ): string {
		$background = self::luminance( $values['background'] ?? '' );
		return null !== $background && $background <= 0.179 ? 'dark' : 'light';
	}

	/**
	 * Keeps the known tokens whose value cannot leave its declaration.
	 *
	 * @param array<mixed> $tokens
	 * @return array<string, string>
	 */
	public static function valid( array $tokens ): array {
		$valid = array();
		foreach ( self::TOKENS as $key ) {
			$value = is_scalar( $tokens[ $key ] ?? null ) ? trim( (string) $tokens[ $key ] ) : '';
			if ( '' !== $value && strlen( $value ) <= 200 && ! str_contains( $value, '/*' ) && preg_match( '/^[a-zA-Z0-9#%(),.\s+\-*\/]+$/', $value ) ) {
				$valid[ $key ] = $value;
			}
		}
		return $valid;
	}

	/**
	 * @return array<float>|null
	 */
	public static function rgb( string $color ): ?array {
		if ( ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim( $color ), $match ) ) {
			return null;
		}
		$hex = 3 === strlen( $match[1] ) ? preg_replace( '/(.)/', '$1$1', $match[1] ) : $match[1];
		return array_map( static fn( string $pair ): float => (float) hexdec( $pair ), str_split( (string) $hex, 2 ) );
	}

	public static function luminance( string $color ): ?float {
		$rgb = self::rgb( $color );
		return null === $rgb ? null : self::relative( $rgb );
	}

	/**
	 * @param array<float> $rgb
	 */
	public static function relative( array $rgb ): float {
		$linear = array_map(
			static function ( float $channel ): float {
				$value = $channel / 255;
				return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
			},
			array_values( $rgb )
		);
		return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
	}

	public static function contrast( float $a, float $b ): float {
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}
}
