<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * @phpstan-type PresetSetting array{enabled: bool, tag_id: string}
 * @phpstan-type SettingsArray array{
 *     enabled: bool,
 *     layout: 'modal'|'box'|'bar',
 *     bar_position: 'top'|'bottom',
 *     require_choice: bool|null,
 *     appearance: 'theme'|'light'|'dark',
 *     texts: array<string, array<string, string>>,
 *     floating_button: 'auto'|'always'|'never',
 *     floating_position: 'left'|'right',
 *     load_css: bool,
 *     imprint_page: int,
 *     presets: array<string, PresetSetting>,
 *     expiry_months: int,
 *     records: bool,
 *     retention_days: int,
 *     gpc: bool,
 *     trail: bool,
 *     webmcp: bool,
 *     webmcp_tokens: list<string>
 * }
 */
final class Settings {

	public const OPTION = 'silvertrail';

	/**
	 * Settings with a code path of their own: presets through silvertrail_register_service(), texts through the theme's JSON.
	 */
	private const NOT_FILTERED = array( 'presets', 'texts' );

	/**
	 * @var array<string, true>
	 */
	private static array $reported = array();

	/**
	 * @return SettingsArray
	 */
	public static function defaults(): array {
		return array(
			'enabled'           => true,
			'layout'            => 'modal',
			'bar_position'      => 'top',
			'require_choice'    => null,
			'appearance'        => 'theme',
			'texts'             => array(),
			'floating_button'   => 'never',
			'floating_position' => 'left',
			'load_css'          => true,
			'imprint_page'      => 0,
			'presets'           => array(),
			'expiry_months'     => 6,
			'records'           => false,
			'retention_days'    => 365,
			'gpc'               => true,
			'trail'             => true,
			'webmcp'            => true,
			'webmcp_tokens'     => array(),
		);
	}

	/**
	 * What the admin saved, without code.
	 *
	 * @return SettingsArray
	 */
	public static function stored(): array {
		/** @var SettingsArray */
		return self::normalize( array_replace( self::defaults(), self::saved() ) );
	}

	/**
	 * Only what the admin changed. A setting left at its default follows a new default.
	 *
	 * @return array<string, mixed>
	 */
	public static function saved(): array {
		$saved = Core::host()->option( self::OPTION, array() );
		return array_intersect_key( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * @return SettingsArray
	 */
	public static function all(): array {
		$stored = self::stored();
		/** @var SettingsArray */
		$all                     = array_replace( $stored, self::filtered( $stored, true ) );
		$all['require_choice'] ??= self::requires_choice( $all['layout'] );
		return $all;
	}

	public static function requires_choice( string $layout ): bool {
		return 'modal' === $layout;
	}

	public static function get( string $key ): mixed {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Whether code sets the value, in the config file or the filter, so the admin cannot change it.
	 */
	public static function in_code( string $key ): bool {
		if ( in_array( $key, self::NOT_FILTERED, true ) ) {
			return false;
		}
		if ( array_key_exists( $key, self::configured() ) ) {
			return true;
		}
		if ( ! Core::host()->has_filter( 'silvertrail_settings' ) ) {
			return false;
		}
		$stored   = self::stored();
		$defaults = self::defaults();
		return ( self::filtered( $stored )[ $key ] ?? null ) !== ( $stored[ $key ] ?? null )
			|| ( self::filtered( $defaults )[ $key ] ?? null ) !== ( $defaults[ $key ] ?? null );
	}

	/**
	 * Where the value of a setting comes from.
	 *
	 * @return 'code'|'admin'|'default'
	 */
	public static function source( string $key ): string {
		if ( self::in_code( $key ) ) {
			return 'code';
		}
		return ( self::stored()[ $key ] ?? null ) !== ( self::defaults()[ $key ] ?? null ) ? 'admin' : 'default';
	}

	/**
	 * @param array<mixed> $values
	 * @return array<string, mixed>
	 */
	public static function normalize( array $values ): array {
		$defaults = self::defaults();
		$clean    = array();
		foreach ( $values as $key => $value ) {
			$clean[ $key ] = match ( $key ) {
				'layout'            => self::layout( $value ),
				'appearance'        => in_array( $value, array( 'light', 'dark' ), true ) ? $value : 'theme',
				'imprint_page'      => abs( (int) $value ),
				'expiry_months'     => self::clamp( $value, 1, 13, $defaults['expiry_months'] ),
				'retention_days'    => self::clamp( $value, 30, 3650, $defaults['retention_days'] ),
				'floating_button'   => self::floating_button( $value ),
				'floating_position' => 'right' === $value ? 'right' : 'left',
				'bar_position'      => 'bottom' === $value ? 'bottom' : 'top',
				'webmcp_tokens'     => self::tokens( $value ),
				'require_choice'    => null === $value ? null : (bool) $value,
				'enabled', 'load_css', 'records', 'gpc', 'trail', 'webmcp' => (bool) $value,
				default             => $value,
			};
		}
		return $clean;
	}

	/**
	 * @param SettingsArray $values
	 * @return array<string, mixed>
	 */
	private static function filtered( array $values, bool $report = false ): array {
		$configured = self::configured();
		$input      = array_replace( array_diff_key( $values, array_flip( self::NOT_FILTERED ) ), self::normalize( $configured ) );
		if ( $report ) {
			foreach ( self::invalid( $configured ) as $key => $used ) {
				/* translators: 1: setting key, 2: the value used instead */
				self::wrong( $key, sprintf( __( 'The config sets an invalid "%1$s", so Silvertrail uses %2$s.', 'silvertrail' ), $key, $used ) );
			}
		}
		if ( ! Core::host()->has_filter( 'silvertrail_settings' ) ) {
			return $input;
		}

		/**
		 * Sets any admin setting in code. The admin then shows it as set in code.
		 *
		 * @param array<string, mixed> $settings Every setting except presets and texts.
		 */
		$filtered = Core::host()->filter( 'silvertrail_settings', $input );
		$filtered = is_array( $filtered ) ? $filtered : array();
		$known    = array_intersect_key( $filtered, $input );
		$clean    = self::normalize( $known );

		if ( $report ) {
			foreach ( array_diff_key( $filtered, $input ) as $key => $value ) {
				/* translators: %s: setting key */
				self::wrong( (string) $key, sprintf( __( 'The silvertrail_settings filter cannot set "%s".', 'silvertrail' ), $key ) );
			}
			foreach ( self::invalid( $known ) as $key => $used ) {
				/* translators: 1: setting key, 2: the value used instead */
				self::wrong( $key, sprintf( __( 'The silvertrail_settings filter returned an invalid "%1$s", so Silvertrail uses %2$s.', 'silvertrail' ), $key, $used ) );
			}
		}
		return $clean;
	}

	/**
	 * The settings the site's config file sets, without the ones that have their own way in.
	 *
	 * @return array<string, mixed>
	 */
	private static function configured(): array {
		/** @var array<string, mixed> */
		return array_diff_key( array_intersect_key( Core::configured( 'settings' ), self::defaults() ), array_flip( self::NOT_FILTERED ) );
	}

	/**
	 * The values Silvertrail had to change, as the JSON of what it uses instead.
	 *
	 * @param array<mixed> $values
	 * @return array<string, string>
	 */
	private static function invalid( array $values ): array {
		$clean   = self::normalize( $values );
		$invalid = array();
		foreach ( $values as $key => $value ) {
			if ( $clean[ $key ] !== $value && ! ( is_scalar( $value ) && is_scalar( $clean[ $key ] ) && (string) $clean[ $key ] === (string) $value ) ) {
				$invalid[ (string) $key ] = (string) json_encode( $clean[ $key ] );
			}
		}
		return $invalid;
	}

	private static function layout( mixed $value ): string {
		return in_array( $value, array( 'box', 'bar' ), true ) ? $value : 'modal';
	}

	private static function floating_button( mixed $value ): string {
		if ( true === $value ) {
			return 'always';
		}
		return in_array( $value, array( 'always', 'never' ), true ) ? $value : 'auto';
	}

	/**
	 * @return list<string>
	 */
	private static function tokens( mixed $value ): array {
		$tokens = array();
		foreach ( is_array( $value ) ? $value : array( $value ) as $token ) {
			if ( is_string( $token ) && '' !== trim( $token ) ) {
				$tokens[] = trim( $token );
			}
		}
		return array_values( array_unique( $tokens ) );
	}

	private static function clamp( mixed $value, int $min, int $max, int $fallback ): int {
		return is_numeric( $value ) ? max( $min, min( $max, (int) $value ) ) : $fallback;
	}

	private static function wrong( string $key, string $message ): void {
		if ( isset( self::$reported[ $key ] ) ) {
			return;
		}
		self::$reported[ $key ] = true;
		Core::host()->wrong( 'silvertrail_settings', $message );
	}

	public static function reset(): void {
		self::$reported = array();
	}
}
