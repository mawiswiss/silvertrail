<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * Holds back the scripts and iframes of known services in HTML: a finished page, or a host's content
 * when it gates scripts in its own way. A script only gets a new opening tag, an iframe a placeholder.
 */
final class Gate {

	private const MARK = 'data-silvertrail-wrapped';

	private const SCRIPT_TYPES = array( '', 'text/javascript', 'application/javascript', 'text/ecmascript', 'application/ecmascript', 'module' );

	/**
	 * Walks the page with string search, because one pattern over whole elements gives up on a large inline script.
	 */
	public static function html( string $html, string $appearance, bool $scripts = true ): string {
		$out = '';
		$at  = 0;
		while ( 1 === preg_match( '#<!--|<(script|iframe|template|textarea)\b#i', $html, $found, PREG_OFFSET_CAPTURE, $at ) ) {
			$start = $found[0][1];
			$tag   = strtolower( $found[1][0] ?? '' );
			if ( '' === $tag ) {
				$close = strpos( $html, '-->', $start + 4 );
				$end   = false === $close ? strlen( $html ) : $close + 3;
			} else {
				$close = stripos( $html, '</' . $tag, $start );
				$gt    = false === $close ? false : strpos( $html, '>', $close );
				$end   = false === $gt ? strlen( $html ) : $gt + 1;
			}
			$element = substr( $html, $start, $end - $start );
			$out    .= substr( $html, $at, $start - $at ) . match ( $tag ) {
				'script' => $scripts ? self::script( $element ) : $element,
				'iframe' => self::iframe( $element, $appearance ),
				default  => $element,
			};
			$at = $end;
		}
		return $out . substr( $html, $at );
	}

	/**
	 * Puts an embed into its service's placeholder, as the WordPress plugin does.
	 */
	public static function wrap( string $html, string $service, string $appearance ): string {
		$config = Config::get();
		if ( ! isset( $config['services'][ $service ] ) || in_array( $service, Config::essential_ids(), true ) ) {
			return $html;
		}

		$size = null;
		$html = preg_replace_callback(
			'#<iframe\b[^>]*>#i',
			static function ( array $tag ) use ( &$size ): string {
				$size ??= self::size( self::attributes( $tag[0] ) );
				return substr_replace( $tag[0], ' ' . self::MARK, 7, 0 );
			},
			$html
		) ?? $html;

		$placeholder = self::sized(
			Core::host()->render(
				'embed',
				array(
					'service' => $service,
					'name'    => $config['services'][ $service ]['name'],
					'texts'   => Texts::all(),
					'theme'   => $appearance,
					'actions' => self::actions( $service ),
				)
			),
			(string) $size
		);
		$end         = strripos( $placeholder, '</template>' );
		return false === $end ? $placeholder : substr_replace( $placeholder, $html, $end, 0 );
	}

	private static function script( string $element ): string {
		$open       = substr( $element, 0, (int) strpos( $element, '>' ) + 1 );
		$attributes = self::attributes( $open );
		$type       = strtolower( trim( $attributes['type'] ?? '' ) );
		if ( ! in_array( $type, self::SCRIPT_TYPES, true ) ) {
			return $element;
		}
		$service = $attributes['data-silvertrail'] ?? ( isset( $attributes['src'] ) ? Config::service_for_url( $attributes['src'] ) : null );
		if ( null === $service || ! self::gated( $service ) ) {
			return $element;
		}

		$rest  = (string) preg_replace( '#\s(type|data-silvertrail)(?=[\s=/>])(\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>"\']+))?#i', '', substr( $open, 7 ) );
		$added = ' type="text/plain" data-silvertrail="' . Core::host()->attr( $service ) . '"';
		if ( '' !== $type && 'text/javascript' !== $type ) {
			$added .= ' data-silvertrail-type="' . Core::host()->attr( $type ) . '"';
		}
		return '<script' . $added . $rest . substr( $element, strlen( $open ) );
	}

	/**
	 * The service of the first iframe from a known host, as in an oEmbed's HTML.
	 */
	public static function service( string $html ): ?string {
		preg_match_all( '#<iframe\b[^>]*>#i', $html, $tags );
		foreach ( $tags[0] as $tag ) {
			$src     = self::attributes( $tag )['src'] ?? '';
			$service = '' === $src ? null : Config::service_for_url( $src );
			if ( null !== $service ) {
				return $service;
			}
		}
		return null;
	}

	private static function iframe( string $element, string $appearance ): string {
		if ( str_contains( $element, self::MARK ) ) {
			return $element;
		}
		$service = self::service( substr( $element, 0, (int) strpos( $element, '>' ) + 1 ) );
		return null === $service ? $element : self::wrap( $element, $service, $appearance );
	}

	private static function gated( string $service ): bool {
		return isset( Config::get()['services'][ $service ] ) && ! in_array( $service, Config::essential_ids(), true ) && ! Config::ungated( $service );
	}

	/**
	 * @return array<string, string> Lowercase name => decoded value, '' for a boolean attribute.
	 */
	public static function attributes( string $tag ): array {
		preg_match_all( '#\s([^\s=/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+)))?#', (string) preg_replace( '#^<[a-z0-9]+#i', '', $tag ), $found, PREG_SET_ORDER );
		$attributes = array();
		foreach ( $found as $match ) {
			$name = strtolower( $match[1] );
			if ( ! isset( $attributes[ $name ] ) ) {
				$attributes[ $name ] = html_entity_decode( ( $match[2] ?? '' ) . ( $match[3] ?? '' ) . ( $match[4] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}
		return $attributes;
	}

	/**
	 * The iframe's size as custom properties. Its inline style beats its attributes, as in CSS.
	 *
	 * @param array<string, string> $attributes
	 */
	private static function size( array $attributes ): string {
		$width  = self::attribute( $attributes['width'] ?? null, true );
		$height = self::attribute( $attributes['height'] ?? null, false );
		$ratio  = '';
		foreach ( isset( $attributes['style'] ) ? explode( ';', $attributes['style'] ) : array() as $declaration ) {
			$pair = explode( ':', $declaration, 2 );
			if ( 2 !== count( $pair ) ) {
				continue;
			}
			$property = strtolower( trim( $pair[0] ) );
			$value    = strtolower( trim( $pair[1] ) );
			if ( 'width' === $property ) {
				$width = self::length( $value, true );
			} elseif ( 'height' === $property ) {
				$height = self::length( $value, false );
			} elseif ( 'aspect-ratio' === $property ) {
				$ratio = 1 === preg_match( '#^\d+(\.\d+)?(\s*/\s*\d+(\.\d+)?)?$#', $value ) ? $value : '';
			}
		}

		$properties = '' === $width ? array() : array( "--silvertrail-embed-width:{$width}" );
		if ( '' !== $height ) {
			$properties[] = "--silvertrail-embed-height:{$height}";
			$properties[] = '--silvertrail-embed-ratio:auto';
		} elseif ( '' !== $ratio ) {
			$properties[] = "--silvertrail-embed-ratio:{$ratio}";
		}
		return implode( ';', $properties );
	}

	private static function attribute( ?string $value, bool $percent ): string {
		if ( null === $value || 1 !== preg_match( '/^\s*(\d+(?:\.\d+)?)(%?)/', $value, $match ) || (float) $match[1] <= 0 ) {
			return '';
		}
		if ( '%' === $match[2] ) {
			return $percent ? "{$match[1]}%" : '';
		}
		return "{$match[1]}px";
	}

	private static function length( string $value, bool $percent ): string {
		if ( 1 !== preg_match( '/^(\d+(?:\.\d+)?)(px|%|r?em|vw|vh|svh|dvh|lvh)$/', $value, $match ) || (float) $match[1] <= 0 ) {
			return '';
		}
		return '%' !== $match[2] || $percent ? $value : '';
	}

	private static function sized( string $placeholder, string $size ): string {
		if ( '' === $size || 1 !== preg_match( '#<([a-z][a-z0-9-]*)\b[^>]*\sdata-silvertrail-embed\b[^>]*>#i', $placeholder, $tag, PREG_OFFSET_CAPTURE ) ) {
			return $placeholder;
		}
		$open  = $tag[0][0];
		$style = self::attributes( $open )['style'] ?? null;
		if ( null === $style ) {
			$sized = substr_replace( $open, ' style="' . $size . '"', strlen( $tag[1][0] ) + 1, 0 );
		} else {
			$style = rtrim( trim( $style ), ';' );
			$sized = (string) preg_replace( '#\sstyle\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>"\']+)#i', ' style="' . Core::host()->attr( '' === $style ? $size : "{$style};{$size}" ) . '"', $open, 1 );
		}
		return substr_replace( $placeholder, $sized, $tag[0][1], strlen( $open ) );
	}

	/**
	 * @return list<array{label: string, grant: list<string>}>
	 */
	private static function actions( string $service ): array {
		$actions = array();
		foreach ( (array) Core::host()->filter( 'silvertrail_embed_actions', array(), $service ) as $action ) {
			if ( ! is_array( $action ) || ! is_string( $action['label'] ?? null ) || '' === trim( $action['label'] ) ) {
				continue;
			}
			if ( isset( $action['grant'] ) ) {
				$grant = self::services( (array) $action['grant'] );
				if ( array() !== $grant ) {
					$actions[] = array(
						'label' => $action['label'],
						'grant' => $grant,
					);
				}
			} elseif ( ! empty( $action['open'] ) ) {
				$actions[] = array(
					'label' => $action['label'],
					'grant' => array(),
				);
			}
		}
		return $actions;
	}

	/**
	 * A group ID stands for all its services.
	 *
	 * @param array<mixed> $ids
	 * @return list<string>
	 */
	private static function services( array $ids ): array {
		$services = Config::get()['services'];
		$found    = array();
		foreach ( $ids as $id ) {
			if ( ! is_string( $id ) ) {
				continue;
			}
			if ( isset( $services[ $id ] ) ) {
				$found[] = $id;
				continue;
			}
			foreach ( $services as $service_id => $service ) {
				if ( $service['group'] === $id ) {
					$found[] = $service_id;
				}
			}
		}
		return array_values( array_diff( array_unique( $found ), Config::essential_ids() ) );
	}
}
