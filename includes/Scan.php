<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Config;
use Silvertrail\Core\Scan as CoreScan;

defined( 'ABSPATH' ) || exit;

/**
 * Shows a page as a first-time visitor sees it, for the leak check on the Tools tab.
 */
final class Scan {

	public const PARAM = CoreScan::PARAM;

	public static function register(): void {
		add_filter( 'determine_current_user', array( self::class, 'visitor' ), PHP_INT_MAX );
		add_action( 'send_headers', array( self::class, 'headers' ) );
		if ( self::active() ) {
			self::forget_choices();
		}
	}

	/**
	 * Once the scan agreed, the WP Consent API cookies are the scan's own.
	 */
	private static function forget_choices(): void {
		$agreed = isset( $_COOKIE[ Config::cookie( true ) ] );
		foreach ( array_keys( $_COOKIE ) as $name ) {
			if ( Config::cookie( false ) === $name || ( ! $agreed && str_starts_with( (string) $name, 'wp_consent_' ) ) ) {
				unset( $_COOKIE[ $name ] );
			}
		}
	}

	public static function active(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- it only drops privileges.
		return isset( $_GET[ self::PARAM ] ) && ! is_admin();
	}

	public static function visitor( mixed $user ): mixed {
		return self::active() ? 0 : $user;
	}

	public static function headers(): void {
		if ( self::active() ) {
			nocache_headers();
		}
	}

	public static function enqueue(): void {
		wp_register_script( 'silvertrail-scan-findings', plugins_url( 'assets/scan-findings.js', SILVERTRAIL_FILE ), array(), SILVERTRAIL_VERSION, true );
		wp_enqueue_script( 'silvertrail-scan', plugins_url( 'assets/scan.js', SILVERTRAIL_FILE ), array( 'silvertrail-scan-findings', 'wp-a11y' ), SILVERTRAIL_VERSION, true );
		wp_add_inline_script( 'silvertrail-scan', 'window.silvertrailScan = ' . wp_json_encode( self::data(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function data(): array {
		return CoreScan::data( home_url( '/' ), Admin\SettingsPage::url(), (bool) get_option( Admin\SettingsPage::LICENSE_SEEN ), get_bloginfo( 'name' ), get_bloginfo( 'language' ) );
	}
}
