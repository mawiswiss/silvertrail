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

	private const COLOURS = array(
		'background' => '',
		'text'       => '',
		'accent'     => '',
		'on-accent'  => '',
	);

	/**
	 * The appearance from the settings, else the one the site's own background makes.
	 */
	public static function appearance(): string {
		$appearance = Settings::get( 'appearance' );
		return in_array( $appearance, array( 'light', 'dark' ), true ) ? (string) $appearance : self::scheme();
	}

	/**
	 * Whether the site's own design is light or dark, judged by its background.
	 */
	public static function scheme(): string {
		return self::own( self::base()[1] );
	}

	/**
	 * The tokens for an appearance, or for the current one, after the silvertrail_design filter.
	 *
	 * @return array<string, string>
	 */
	public static function tokens( string $mode = '' ): array {
		$mode = '' === $mode ? self::appearance() : $mode;
		return self::finish( ...self::adapt( $mode ), mode: $mode )[0];
	}

	/**
	 * The site's own values for an appearance, before the filter changes them.
	 *
	 * @return array<string, string>
	 */
	public static function theme( string $mode ): array {
		return self::adapt( $mode )[0];
	}

	public static function css(): string {
		$mode                    = self::appearance();
		list( $tokens, $scheme ) = self::finish( ...self::adapt( $mode ), mode: $mode );
		$rules                   = array();
		foreach ( $tokens as $key => $value ) {
			$rules[] = "--silvertrail-{$key}:{$value}";
		}
		if ( '' !== $scheme ) {
			$rules[] = "color-scheme:{$scheme}";
		}
		return array() === $rules ? '' : '.silvertrail,.silvertrail-embed,.silvertrail-reopen{' . implode( ';', $rules ) . '}';
	}

	/**
	 * The host's design with the config file's on top. A new accent in the config gets a readable text.
	 *
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	private static function base(): array {
		list( $tokens, $values ) = Core::host()->design();
		$config                  = self::valid( Core::configured( 'design' ) );
		$on                      = isset( $config['accent'] ) && ! isset( $config['on-accent'] ) ? self::on_accent( $config['accent'] ) : null;
		if ( null !== $on ) {
			$config['on-accent'] = $on;
		}
		return array(
			array_replace( self::COLOURS, $tokens, $config ),
			array_replace( self::COLOURS, array_intersect_key( array_replace( $values, $config ), self::COLOURS ) ),
		);
	}

	/**
	 * The other appearance than the design's own puts its lightest or darkest colour behind and keeps the buttons readable.
	 *
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	private static function adapt( string $mode ): array {
		list( $tokens, $values ) = self::base();

		if ( '' !== $mode && self::own( $values ) !== $mode ) {
			$lightest = 'background';
			$darkest  = 'text';
			$known    = array_filter( array_map( array( self::class, 'luminance' ), $values ), 'is_float' );
			if ( isset( $known['background'], $known['text'] ) ) {
				arsort( $known );
				$lightest = array_key_first( $known ) ?? $lightest;
				asort( $known );
				$darkest = array_key_first( $known ) ?? $darkest;
			}
			$behind = 'dark' === $mode ? $darkest : $lightest;
			$front  = 'dark' === $mode ? $lightest : $darkest;
			$tokens = array(
				'background' => $tokens[ $behind ],
				'text'       => $tokens[ $front ],
			) + $tokens;
			$values = array(
				'background' => $values[ $behind ],
				'text'       => $values[ $front ],
			) + $values;

			$accent   = self::luminance( $values['accent'] );
			$backdrop = self::luminance( $values['background'] );
			$readable = null !== $accent && null !== $backdrop ? self::contrast( $accent, $backdrop ) >= 3 : 'background' === $behind;
			if ( ! $readable ) {
				$tokens = self::swap( $tokens, 'accent', 'on-accent' );
				$values = self::swap( $values, 'accent', 'on-accent' );
			}
		}

		$text = self::rgb( $values['text'] );
		$back = self::rgb( $values['background'] );
		if ( null !== $text && null !== $back ) {
			// The same 72% mix as --silvertrail-muted in silvertrail.css.
			$muted = array_map( static fn( float $t, float $b ): float => 0.72 * $t + 0.28 * $b, $text, $back );
			if ( self::contrast( self::relative( $muted ), self::relative( $back ) ) < 4.5 ) {
				$tokens['muted'] = $tokens['text'];
			}
		}
		return array( self::valid( $tokens ), $values );
	}

	/**
	 * The tokens after the silvertrail_design filter, with a readable text on a new accent, and the scheme they make.
	 *
	 * @param array<string, string> $tokens   The site's own values, as CSS.
	 * @param array<string, string> $resolved The same values as colours, where the host knows them.
	 * @return array{0: array<string, string>, 1: string}
	 */
	private static function finish( array $tokens, array $resolved, string $mode ): array {
		$filtered = Core::host()->filter( 'silvertrail_design', $tokens, $mode );
		$filtered = self::valid( is_array( $filtered ) ? $filtered : array() );
		$changed  = static fn( string $key ): bool => ( $filtered[ $key ] ?? '' ) !== ( $tokens[ $key ] ?? '' );

		$on = self::on_accent( $filtered['accent'] ?? '' );
		if ( $changed( 'accent' ) && ! $changed( 'on-accent' ) && null !== $on ) {
			$filtered['on-accent'] = $on;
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

	private static function on_accent( string $accent ): ?string {
		$luminance = self::luminance( $accent );
		return null === $luminance ? null : ( $luminance > 0.179 ? '#111111' : '#ffffff' );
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

	/**
	 * @param array<string, string> $tokens
	 * @return array<string, string>
	 */
	private static function swap( array $tokens, string $a, string $b ): array {
		list( $tokens[ $a ], $tokens[ $b ] ) = array( $tokens[ $b ] ?? '', $tokens[ $a ] ?? '' );
		return $tokens;
	}
}
