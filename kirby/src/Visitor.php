<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Silvertrail\Core\Config;
use Silvertrail\Core\Consent;

/**
 * What silvertrail() returns: the visitor's choice and the site's services.
 */
final class Visitor {

	/**
	 * Whether the visitor allowed a service, or every service of a group. Reads the cookie,
	 * so Kirby renders a page that calls it anew for every visitor who has made a choice.
	 */
	public function has( string $id ): bool {
		return Consent::has( $id );
	}

	/**
	 * @return array{status: 'granted'|'mixed'|'denied', granted: list<string>, denied: list<string>}
	 */
	public function state( string $id ): array {
		return Consent::state( $id );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function config(): array {
		return Config::get();
	}
}
