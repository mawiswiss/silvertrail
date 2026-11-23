<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Records as CoreRecords;
use Silvertrail\Core\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress's side of the consent records: the table, the daily job, the REST route and the download.
 * Core checks, stores and exports each record.
 */
final class Records {

	public const TABLE = 'silvertrail_records';
	public const CRON  = 'silvertrail_prune_records';

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'route' ) );
		add_action( self::CRON, array( self::class, 'prune' ) );
		add_action( 'admin_post_silvertrail_export', array( self::class, 'download' ) );
		add_action( 'add_option_' . Settings::OPTION, array( self::class, 'sync' ) );
		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'sync' ) );
		add_action( 'admin_init', array( self::class, 'heal' ) );
	}

	public static function enabled(): bool {
		return CoreRecords::enabled();
	}

	public static function listening(): bool {
		return CoreRecords::listening();
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				consent_id char(32) NOT NULL,
				revision int(10) unsigned NOT NULL,
				choices text NOT NULL,
				source varchar(20) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY consent_id (consent_id),
				KEY created_at (created_at)
			) {$charset};"
		);
	}

	public static function sync(): void {
		if ( self::enabled() ) {
			self::install();
		}
		if ( self::enabled() || self::has_rows() ) {
			if ( ! wp_next_scheduled( self::CRON ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
			}
		} else {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * Settings written past the option hooks, by a filter or a database import, still get the table and the job.
	 */
	public static function heal(): void {
		if ( self::enabled() && ! wp_next_scheduled( self::CRON ) ) {
			self::sync();
		}
	}

	private static function has_rows(): bool {
		global $wpdb;
		$suppress = $wpdb->suppress_errors();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a custom table that may not exist.
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i LIMIT 1', self::table() ) );
		$wpdb->suppress_errors( $suppress );
		return null !== $id;
	}

	public static function route(): void {
		if ( ! self::listening() ) {
			return;
		}
		register_rest_route(
			'silvertrail/v1',
			'/record',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'record' ),
				// Cached pages carry no usable nonce, so anyone may post. Listeners must treat the data as unverified.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Core fires silvertrail_recorded for every decision a visitor makes, with the record. The data comes from the browser unverified.
	 */
	public static function record( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return match ( CoreRecords::receive( (string) $request->get_body(), new RecordTable() ) ) {
			413     => new WP_Error( 'silvertrail_too_large', 'Too large.', array( 'status' => 413 ) ),
			400     => new WP_Error( 'silvertrail_invalid', 'Invalid record.', array( 'status' => 400 ) ),
			default => new WP_REST_Response( null, 204 ),
		};
	}

	public static function prune(): void {
		CoreRecords::prune( new RecordTable() );
		if ( ! self::enabled() && ! self::has_rows() ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * @param resource $handle
	 */
	public static function export( $handle ): int {
		return CoreRecords::export( new RecordTable(), $handle );
	}

	public static function download(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'silvertrail' ), 403 );
		}
		check_admin_referer( 'silvertrail_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="silvertrail-records-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$output = fopen( 'php://output', 'w' );
		if ( false !== $output ) {
			self::export( $output );
			fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output.
		}
		exit;
	}

	public static function privacy_text(): string {
		if ( ! self::enabled() ) {
			return '';
		}
		return '<p>' . __( 'When you make a choice in the privacy settings, we store a random consent ID, the choices, the version of the settings and the time. We store no IP address and no browser details. The record lets us show that you consented, and we delete it after the retention period.', 'silvertrail' ) . '</p>';
	}
}
