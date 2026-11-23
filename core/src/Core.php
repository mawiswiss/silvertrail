<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

use LogicException;

final class Core {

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
}
