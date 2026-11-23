<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * Reads the consent cookie. Only meaningful on uncached requests such as form posts.
 */
final class Consent {

	/**
	 * @return array{n: int, c: list<string>, t: int, g: bool}|null
	 */
	public static function cookie(): ?array {
		$raw = Core::host()->cookie( Config::cookie() );
		if ( null === $raw ) {
			return null;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || ! isset( $data['n'], $data['c'] ) || ! is_array( $data['c'] ) ) {
			return null;
		}
		return array(
			'n' => (int) $data['n'],
			'c' => array_values( array_filter( $data['c'], 'is_string' ) ),
			't' => (int) ( $data['t'] ?? 0 ),
			'g' => ! empty( $data['g'] ),
		);
	}

	/**
	 * @return list<string>
	 */
	public static function consented_ids(): array {
		$cookie = self::cookie();
		if ( null === $cookie || $cookie['n'] < Config::revision() || ( ! $cookie['g'] && self::gpc() ) ) {
			return array();
		}
		return array_values( array_intersect( $cookie['c'], array_keys( Config::get()['services'] ) ) );
	}

	/**
	 * Whether this request carries Global Privacy Control and the site honours it.
	 */
	public static function gpc(): bool {
		return Settings::get( 'gpc' ) && '1' === Core::host()->header( 'Sec-GPC' );
	}

	public static function has( string $id ): bool {
		return 'granted' === self::state( $id )['status'];
	}

	/**
	 * @return array{status: 'granted'|'mixed'|'denied', granted: list<string>, denied: list<string>}
	 */
	public static function state( string $id ): array {
		$services = Config::get()['services'];
		$ids      = isset( $services[ $id ] ) ? array( $id ) : array_keys( array_filter( $services, static fn( array $service ): bool => $service['group'] === $id ) );
		$ids      = array() === $ids ? array( $id ) : $ids;
		$granted  = array_values( array_intersect( $ids, array_merge( Config::essential_ids(), self::consented_ids() ) ) );
		$denied   = array_values( array_diff( $ids, $granted ) );
		if ( array() === $denied ) {
			$status = 'granted';
		} elseif ( array() === $granted ) {
			$status = 'denied';
		} else {
			$status = 'mixed';
		}
		return array(
			'status'  => $status,
			'granted' => $granted,
			'denied'  => $denied,
		);
	}
}
