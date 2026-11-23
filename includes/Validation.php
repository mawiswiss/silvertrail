<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Core's check over every installed language, with what only WordPress knows: WebMCP tokens and the privacy policy.
 *
 * @phpstan-type Report array{services: int, problems: list<string>, notes: list<string>, privacy: string}
 */
final class Validation {

	/**
	 * @return Report
	 */
	public static function run(): array {
		$report = Core::check( array_merge( array( 'en_US', get_locale() ), get_available_languages() ) );

		foreach ( WebMcp::tokens() as $token ) {
			if ( '' !== $token['problem'] ) {
				$report['problems'][] = $token['problem'];
			} else {
				$report['notes'][] = sprintf( 'WebMCP token for %s on %s, valid until %s.', $token['feature'], $token['origin'], wp_date( 'Y-m-d', $token['expiry'] ) );
			}
		}

		return $report + array(
			'privacy' => Plugin::privacy_pending() ? trim( html_entity_decode( wp_strip_all_tags( str_replace( '</p>', "</p>\n", Plugin::privacy_suggestion() ) ), ENT_QUOTES ) ) : '',
		);
	}

	public static function privacy_warning(): string {
		return 'Silvertrail suggests this text for the privacy policy, and the Policy Guide has not shown it yet: ' . admin_url( 'options-privacy.php?tab=policyguide' );
	}
}
