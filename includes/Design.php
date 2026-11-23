<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Design as CoreDesign;

defined( 'ABSPATH' ) || exit;

final class Design {

	public const TOKENS = CoreDesign::TOKENS;

	/**
	 * @var array<string, string>
	 */
	private static array $schemes = array();

	/**
	 * @return array<string, string>
	 */
	public static function tokens( string $mode = '' ): array {
		return self::resolve( '' === $mode ? Frontend::appearance() : $mode )[0];
	}

	/**
	 * Whether the theme itself is light or dark, judged by its background.
	 */
	public static function scheme(): string {
		return self::$schemes[ get_stylesheet() ] ??= CoreDesign::own( self::theme( '' )[1] );
	}

	/**
	 * The theme's values for an appearance, before the filter changes them.
	 *
	 * @return array<string, string>
	 */
	public static function from_theme( string $mode ): array {
		return self::theme( $mode )[0];
	}

	public static function reset(): void {
		self::$schemes = array();
	}

	public static function css(): string {
		list( $tokens, $scheme ) = self::resolve( Frontend::appearance() );
		return CoreDesign::css( $tokens, $scheme );
	}

	/**
	 * @return array{0: array<string, string>, 1: string}
	 */
	private static function resolve( string $mode ): array {
		list( $tokens, $resolved ) = self::theme( $mode );
		return CoreDesign::finish( $tokens, $resolved, $mode );
	}

	/**
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	private static function theme( string $mode ): array {
		if ( ! wp_theme_has_theme_json() ) {
			return array( array(), array() );
		}
		$styles   = wp_get_global_styles();
		$resolved = wp_get_global_styles( array(), array( 'transforms' => array( 'resolve-variables' ) ) );
		$colors   = static fn( array $from ): array => array(
			'background' => self::at( $from, 'color', 'background' ),
			'text'       => self::at( $from, 'color', 'text' ),
			'accent'     => self::at( $from, 'elements', 'button', 'color', 'background' ),
			'on-accent'  => self::at( $from, 'elements', 'button', 'color', 'text' ),
		);
		$tokens   = $colors( $styles );
		$values   = $colors( $resolved );

		$weight = self::at( $styles, 'elements', 'button', 'typography', 'fontWeight' );
		if ( in_array( $weight, array( '', 'inherit' ), true ) ) {
			$weight = self::at( $styles, 'typography', 'fontWeight' );
		}
		$tokens += array(
			'radius'         => self::sides( $styles['elements']['button']['border']['radius'] ?? '0', array( 'topLeft', 'topRight', 'bottomRight', 'bottomLeft' ) ),
			'button-padding' => self::sides( $styles['elements']['button']['spacing']['padding'] ?? '', array( 'top', 'right', 'bottom', 'left' ) ),
			'button-weight'  => $weight,
		);

		if ( '' !== $mode && CoreDesign::own( $values ) !== $mode ) {
			$lightest = 'background';
			$darkest  = 'text';
			$known    = array_filter( array_map( array( CoreDesign::class, 'luminance' ), $values ), 'is_float' );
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

			$accent   = CoreDesign::luminance( $values['accent'] );
			$backdrop = CoreDesign::luminance( $values['background'] );
			$readable = null !== $accent && null !== $backdrop ? CoreDesign::contrast( $accent, $backdrop ) >= 3 : 'background' === $behind;
			if ( ! $readable ) {
				$tokens = self::swap( $tokens, 'accent', 'on-accent' );
				$values = self::swap( $values, 'accent', 'on-accent' );
			}
		}

		$text = CoreDesign::rgb( $values['text'] );
		$back = CoreDesign::rgb( $values['background'] );
		if ( null !== $text && null !== $back ) {
			// The same 72% mix as --silvertrail-muted in silvertrail.css.
			$muted = array_map( static fn( float $t, float $b ): float => 0.72 * $t + 0.28 * $b, $text, $back );
			if ( CoreDesign::contrast( CoreDesign::relative( $muted ), CoreDesign::relative( $back ) ) < 4.5 ) {
				$tokens['muted'] = $tokens['text'];
			}
		}
		return array( CoreDesign::valid( $tokens ), $values );
	}

	/**
	 * @param array<mixed> $styles
	 */
	private static function at( array $styles, string ...$path ): string {
		foreach ( $path as $key ) {
			if ( ! is_array( $styles ) || ! array_key_exists( $key, $styles ) ) {
				return '';
			}
			$styles = $styles[ $key ];
		}
		return is_string( $styles ) ? $styles : '';
	}

	/**
	 * @param array<string> $sides
	 */
	private static function sides( mixed $value, array $sides ): string {
		if ( ! is_array( $value ) ) {
			return is_string( $value ) ? $value : '';
		}
		return implode( ' ', array_map( static fn( string $side ): string => is_string( $value[ $side ] ?? null ) ? $value[ $side ] : '0', $sides ) );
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
