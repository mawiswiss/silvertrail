<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

use LogicException;

final class Core {

	public const LICENSE_URL = 'https://marcwieland.name/support/';

	private static ?Host $host = null;

	public static function boot( Host $host ): void {
		self::$host = $host;
	}

	public static function host(): Host {
		if ( null === self::$host ) {
			throw new LogicException( 'Call Silvertrail\Core\Core::boot() with a Host first.' );
		}
		return self::$host;
	}

	/**
	 * One part of the site's config file, such as its settings, or an empty array.
	 *
	 * @param 'settings'|'texts'|'design'|'groups'|'services' $part
	 * @return array<mixed>
	 */
	public static function configured( string $part ): array {
		$value = self::host()->config()[ $part ] ?? array();
		return is_array( $value ) ? $value : array();
	}

	/**
	 * The one sentence that asks for the honour licence, shown with LICENSE_URL.
	 */
	public static function license(): string {
		return __( 'Silvertrail is free. When you are paid to put it on a client’s site, consider supporting its development with a site license.', 'silvertrail' );
	}
}
