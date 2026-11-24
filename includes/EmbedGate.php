<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\Config;
use Silvertrail\Core\Design;
use Silvertrail\Core\Gate;

defined( 'ABSPATH' ) || exit;

/**
 * Hands embeds from WordPress's content filters to core, which wraps them in a placeholder.
 */
final class EmbedGate {

	public static function register(): void {
		add_filter( 'embed_oembed_html', array( self::class, 'oembed' ), 20, 2 );
		add_filter( 'the_content', array( self::class, 'content' ), 999 );
		// Templates, template parts, patterns and block widgets render outside the_content.
		add_filter( 'render_block_core/html', array( self::class, 'content' ), 20 );
		add_filter( 'widget_text_content', array( self::class, 'content' ), 999 );
		add_filter( 'widget_custom_html_content', array( self::class, 'content' ), 999 );
	}

	public static function oembed( mixed $html, mixed $url ): mixed {
		if ( ! is_string( $html ) || ! is_string( $url ) ) {
			return $html;
		}
		return self::wrap( $html, Config::service_for_url( $url ) ?? Gate::service( $html ) );
	}

	public static function content( mixed $content ): mixed {
		if ( ! is_string( $content ) || false === stripos( $content, '<iframe' ) ) {
			return $content;
		}
		return Gate::html( $content, Design::appearance(), false );
	}

	public static function wrap( string $html, ?string $service ): string {
		return null === $service ? $html : Gate::wrap( $html, $service, Design::appearance() );
	}
}
