<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

final class Banner {

	/**
	 * The banner template's arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function args( string $appearance, string $imprint_url ): array {
		$config = Config::get();
		$groups = array();
		foreach ( $config['groups'] as $id => $group ) {
			$services = array();
			foreach ( $config['services'] as $service_id => $service ) {
				if ( $service['group'] === $id ) {
					$services[ $service_id ] = $service + array(
						'locked' => $group['locked'] || 'exempt' === $service['consent'],
					);
				}
			}
			if ( array() === $services ) {
				continue;
			}
			$groups[ $id ] = $group + array(
				'services' => $services,
				'locked'   => ! in_array( false, array_column( $services, 'locked' ), true ),
			);
		}

		return array(
			'layout'      => Settings::get( 'layout' ),
			'position'    => Settings::get( 'bar_position' ),
			'appearance'  => $appearance,
			'trail'       => (bool) Settings::get( 'trail' ),
			'groups'      => $groups,
			'texts'       => Texts::all(),
			'privacy_url' => Core::host()->privacy_url(),
			'imprint_url' => $imprint_url,
		);
	}
}
