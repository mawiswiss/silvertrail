<?php
/**
 * The WordPress names core and the shared templates call. Unqualified calls in this
 * namespace resolve here first, and the Host answers them.
 *
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

if ( ! defined( 'ABSPATH' ) ) {
	defined( 'SILVERTRAIL_CORE' ) || exit;
}

function __( string $text, string $domain ): string { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore -- mirrors WordPress, so make-pot finds the strings.
	return Core::host()->translate( $text );
}

function _n( string $single, string $plural, int $number, string $domain ): string {
	return Core::host()->translate_plural( $single, $plural, $number );
}

function esc_html( string $text ): string {
	return Core::host()->html( $text );
}

function esc_attr( string $text ): string {
	return Core::host()->attr( $text );
}

function esc_url( string $url ): string {
	return Core::host()->url( $url );
}

/**
 * @param array<string, array<string, bool>> $allowed
 */
function wp_kses( string $html, array $allowed ): string {
	return Core::host()->kses( $html, $allowed );
}

/**
 * @param PHP_URL_HOST|PHP_URL_PATH $component
 */
function wp_parse_url( string $url, int $component ): ?string {
	return Core::host()->url_part( $url, $component );
}
