<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Tags;

defined( 'ABSPATH' ) || exit;

final class Snippets {

	public static function register(): void {
		add_action( 'wp_head', array( self::class, 'print' ), 20 );
	}

	public static function print(): void {
		foreach ( Tags::all() as $tag ) {
			if ( '' !== $tag['src'] ) {
				wp_print_script_tag( $tag['attributes'] + array( 'src' => $tag['src'] ) );
			} else {
				wp_print_inline_script_tag( $tag['code'], $tag['attributes'] );
			}
		}
	}
}
