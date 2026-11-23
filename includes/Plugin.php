<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Settings;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const PREVIEW = 'silvertrail-preview';

	public static function boot(): void {
		Reopen::register();
		Scan::register();
		Records::register();
		Cli::register();
		Abilities::register();
		// Waits until a silvertrail_settings filter added on init counts too.
		add_action( 'wp_loaded', array( self::class, 'start' ) );
		add_action( 'admin_init', array( self::class, 'privacy_text' ) );
		if ( is_admin() ) {
			Admin\SettingsPage::register();
		}
	}

	public static function start(): void {
		if ( ! self::live() ) {
			return;
		}
		Frontend::register();
		ScriptGate::register();
		EmbedGate::register();
		Snippets::register();
		ConsentMode::register();
		ConsentApi::register();
		WebMcp::register();
		Gpc::register();
		add_action( 'wp_footer', array( Reopen::class, 'button' ) );
	}

	/**
	 * One call, because each call adds its own section to the privacy policy guide.
	 */
	public static function privacy_text(): void {
		$text = self::privacy_suggestion();
		if ( '' !== $text && function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'Silvertrail', $text );
		}
	}

	public static function privacy_suggestion(): string {
		return wp_kses_post( Gpc::privacy_text() . Records::privacy_text() );
	}

	/**
	 * Whether a privacy policy is published and the Policy Guide has not shown Silvertrail's current text since.
	 */
	public static function privacy_pending(): bool {
		$text = self::privacy_suggestion();
		if ( '' === $text || '' === get_privacy_policy_url() ) {
			return false;
		}
		// Core keeps here what the Policy Guide last showed for each plugin.
		foreach ( (array) get_post_meta( (int) get_option( 'wp_page_for_privacy_policy' ), '_wp_suggested_privacy_policy_content', false ) as $shown ) {
			if ( is_array( $shown ) && empty( $shown['removed'] ) && ( $shown['policy_text'] ?? null ) === $text ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether Silvertrail works on this request: switched on, or previewed through the URL.
	 */
	public static function live(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a preview only shows what visitors would get.
		return (bool) Settings::get( 'enabled' ) || isset( $_GET[ self::PREVIEW ] ) || Scan::active();
	}

	public static function activated(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::log( self::license() . ' ' . SILVERTRAIL_LICENSE_URL );
		}
	}

	public static function license(): string {
		return __( 'Silvertrail is free. When you are paid to put it on a client’s site, consider supporting its development with a site license.', 'silvertrail' );
	}
}
