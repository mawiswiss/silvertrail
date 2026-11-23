<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- the DOM's own property names.

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Escaping and markup cleaning for hosts without WordPress's own functions, with the same results.
 */
final class Markup {

	/**
	 * Escapes as esc_html() and esc_attr() do, so an entity already in the text stays as it is.
	 */
	public static function escape( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false );
	}

	/**
	 * An http, https, mailto or relative link, escaped. Any other scheme gives ''.
	 */
	public static function url( string $url ): string {
		$scheme = 1 === preg_match( '/^([a-z][a-z0-9+.\-]*):/i', (string) preg_replace( '/[\x00-\x20]+/', '', $url ), $match ) ? strtolower( $match[1] ) : '';
		return in_array( $scheme, array( '', 'http', 'https', 'mailto' ), true ) ? self::escape( $url ) : '';
	}

	/**
	 * @param array<string, array<string, bool>> $allowed Tag => attribute => true.
	 */
	public static function clean( string $html, array $allowed ): string {
		if ( '' === trim( $html ) ) {
			return '';
		}
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$root = $document->getElementsByTagName( 'div' )->item( 0 );
		if ( null === $root ) {
			return '';
		}
		self::walk( $root, $allowed );
		$out = '';
		foreach ( $root->childNodes as $child ) {
			$out .= $document->saveHTML( $child );
		}
		return $out;
	}

	/**
	 * @param array<string, array<string, bool>> $allowed
	 */
	private static function walk( DOMNode $node, array $allowed ): void {
		foreach ( iterator_to_array( $node->childNodes ) as $child ) {
			if ( ! $child instanceof DOMElement ) {
				if ( XML_TEXT_NODE !== $child->nodeType ) {
					$node->removeChild( $child );
				}
				continue;
			}
			$tag = strtolower( $child->localName ?? '' );
			if ( ! isset( $allowed[ $tag ] ) ) {
				$node->removeChild( $child );
				continue;
			}
			foreach ( iterator_to_array( $child->attributes ) as $attribute ) {
				$name = strtolower( $attribute->nodeName );
				if ( empty( $allowed[ $tag ][ $name ] ) || 1 === preg_match( '/^\s*(javascript|data|vbscript):/i', $attribute->nodeValue ?? '' ) ) {
					$child->removeAttribute( $attribute->nodeName );
				}
			}
			self::walk( $child, $allowed );
		}
	}
}
