<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

defined( 'ABSPATH' ) || exit;

/**
 * The active theme's design from its theme.json, for core to turn into the banner's tokens.
 */
final class ThemeJson {

	/**
	 * @var array<string, array{0: array<string, string>, 1: array<string, string>}>
	 */
	private static array $designs = array();

	/**
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	public static function design(): array {
		return self::$designs[ get_stylesheet() ] ??= self::read();
	}

	public static function reset(): void {
		self::$designs = array();
	}

	/**
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	private static function read(): array {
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

		$weight = self::at( $styles, 'elements', 'button', 'typography', 'fontWeight' );
		if ( in_array( $weight, array( '', 'inherit' ), true ) ) {
			$weight = self::at( $styles, 'typography', 'fontWeight' );
		}
		$tokens += array(
			'radius'         => self::sides( $styles['elements']['button']['border']['radius'] ?? '0', array( 'topLeft', 'topRight', 'bottomRight', 'bottomLeft' ) ),
			'button-padding' => self::sides( $styles['elements']['button']['spacing']['padding'] ?? '', array( 'top', 'right', 'bottom', 'left' ) ),
			'button-weight'  => $weight,
		);
		return array( $tokens, $colors( $resolved ) );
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
}
