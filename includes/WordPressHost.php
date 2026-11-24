<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Host;

defined( 'ABSPATH' ) || exit;

/**
 * Core's view of WordPress. Core passes its own silvertrail_ hook names and literal strings.
 */
final class WordPressHost implements Host {

	public function filter( string $hook, mixed $value, mixed ...$args ): mixed {
		return apply_filters( $hook, $value, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}

	public function has_filter( string $hook ): bool {
		return (bool) has_filter( $hook );
	}

	public function action( string $hook, mixed ...$args ): void {
		do_action( $hook, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}

	public function option( string $name, mixed $fallback = null ): mixed {
		return get_option( $name, $fallback );
	}

	public function save( string $name, mixed $value, bool $autoload ): void {
		update_option( $name, $value, $autoload );
	}

	public function min_revision(): int {
		return 0;
	}

	public function config(): array {
		return array();
	}

	public function design(): array {
		return ThemeJson::design();
	}

	public function translate( string $text ): string {
		return __( $text, 'silvertrail' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	public function translate_plural( string $single, string $plural, int $number ): string {
		return _n( $single, $plural, $number, 'silvertrail' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralSingle, WordPress.WP.I18n.NonSingularStringLiteralPlural
	}

	public function locale(): string {
		return determine_locale();
	}

	public function in_locale( string $locale, callable $callback ): mixed {
		$switched = switch_to_locale( $locale );
		try {
			return $callback();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	public function html( string $text ): string {
		return esc_html( $text );
	}

	public function attr( string $text ): string {
		return esc_attr( $text );
	}

	public function url( string $url ): string {
		return esc_url( $url );
	}

	public function kses( string $html, array $allowed ): string {
		return wp_kses( $html, $allowed );
	}

	public function url_part( string $url, int $component ): ?string {
		$part = wp_parse_url( $url, $component );
		return is_string( $part ) ? $part : null;
	}

	public function cookie( string $name ): ?string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- core validates every field.
		return isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? wp_unslash( $_COOKIE[ $name ] ) : null;
	}

	public function header( string $name ): ?string {
		$key = 'HTTP_' . strtoupper( str_replace( '-', '_', $name ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- core compares it to a literal.
		return isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? $_SERVER[ $key ] : null;
	}

	public function cookie_suffix(): string {
		return is_multisite() && ! is_main_site() ? '_' . get_current_blog_id() : '';
	}

	public function home_path(): string {
		return (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH );
	}

	public function privacy_url(): string {
		return (string) get_privacy_policy_url();
	}

	public function scanning(): bool {
		return Scan::active();
	}

	public function file( array $names ): string {
		return locate_template( array_map( static fn( string $name ): string => "silvertrail/{$name}", $names ) );
	}

	public function render( string $template, array $args ): string {
		return Templates::capture( $template, $args );
	}

	public function wrong( string $source, string $message ): void {
		_doing_it_wrong( esc_html( $source ), esc_html( $message ), '1.0.0' );
	}

	public function ready(): bool {
		return (bool) did_action( 'init' );
	}
}
