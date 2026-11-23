<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\ConsentMode as Defaults;

defined( 'ABSPATH' ) || exit;

final class ConsentMode {

	public static function register(): void {
		add_action( 'wp_head', array( self::class, 'print' ), -10 );
	}

	public static function print(): void {
		$code = Defaults::script();
		if ( '' !== $code ) {
			wp_print_inline_script_tag( $code, array( 'id' => 'silvertrail-consent-mode' ) );
		}
	}
}
