<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * What the shell lists, the same on every host. Each shell prints the rows its own way.
 */
final class Shell {

	/**
	 * One row a service.
	 *
	 * @return list<array{id: string, group: string, name: string, consent: string, hosts: string}>
	 */
	public static function services(): array {
		$essential = Config::essential_ids();
		$rows      = array();
		foreach ( Config::get()['services'] as $id => $service ) {
			$rows[] = array(
				'id'      => $id,
				'group'   => $service['group'],
				'name'    => $service['name'],
				'consent' => in_array( $id, $essential, true ) ? 'not needed' : 'required',
				'hosts'   => implode( ' ', $service['hosts'] ),
			);
		}
		return $rows;
	}

	/**
	 * One row a setting, with where its value comes from. The presets and the texts have their own code paths, so they are left out.
	 *
	 * @return list<array{key: string, value: mixed, source: 'code'|'admin'|'default'}>
	 */
	public static function settings(): array {
		$rows = array();
		foreach ( array_diff_key( Settings::all(), array_flip( array( 'presets', 'texts' ) ) ) as $key => $value ) {
			$rows[] = array(
				'key'    => $key,
				'value'  => $value,
				'source' => Settings::source( $key ),
			);
		}
		return $rows;
	}
}
