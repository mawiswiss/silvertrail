<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * HTML as a browser reads it, one node a line: attributes sorted and decoded, whitespace collapsed, comments dropped.
 * Two hosts that escape the same text differently, as `&#038;` and `&amp;`, give the same lines.
 */
final class Canonical {

	public static function html( string $html ): string {
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$lines = array();
		$body  = $document->getElementsByTagName( 'body' )->item( 0 );
		foreach ( null === $body ? array() : $body->childNodes as $node ) {
			self::node( $node, 0, $lines );
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * @param list<string> $lines
	 */
	private static function node( DOMNode $node, int $depth, array &$lines ): void {
		$indent = str_repeat( '  ', $depth );
		if ( $node instanceof DOMText ) {
			$text = trim( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) );
			if ( '' !== $text ) {
				$lines[] = $indent . $text;
			}
			return;
		}
		if ( ! $node instanceof DOMElement ) {
			return;
		}
		$attributes = array();
		foreach ( $node->attributes as $attribute ) {
			$attributes[ $attribute->name ] = $attribute->value;
		}
		ksort( $attributes );
		$open = '<' . $node->tagName;
		foreach ( $attributes as $name => $value ) {
			$open .= ' ' . $name . '="' . $value . '"';
		}
		$lines[] = $indent . $open . '>';
		foreach ( $node->childNodes as $child ) {
			self::node( $child, $depth + 1, $lines );
		}
	}
}
