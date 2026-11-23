<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * The floating button that opens the privacy settings again.
 */
final class Reopen {

	public const ICON = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-4.6-4.2A4 4 0 0 1 12 2Zm-3.5 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm7 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm-6 2a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"/></svg>';

	private const SVG_TAGS = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' );

	private const SVG_ATTRIBUTES = array( 'xmlns', 'viewbox', 'width', 'height', 'class', 'aria-hidden', 'focusable', 'fill', 'fill-rule', 'clip-rule', 'opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'transform', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'points' );

	/**
	 * The template's arguments, or null while the button stays away.
	 *
	 * @return array{label: string, appearance: string, mode: string, position: string, icon: string}|null
	 */
	public static function button( string $appearance ): ?array {
		$mode = Settings::get( 'floating_button' );
		if ( 'never' === $mode || array() === Config::consent_ids() ) {
			return null;
		}
		return array(
			'label'      => Texts::all()['reopen'],
			'appearance' => $appearance,
			'mode'       => (string) $mode,
			'position'   => (string) Settings::get( 'floating_position' ),
			'icon'       => self::icon(),
		);
	}

	/**
	 * The icon, as inline SVG or an image. Other markup is stripped.
	 */
	public static function icon(): string {
		/**
		 * Replaces the icon of the floating button. The button keeps its label for screen readers.
		 *
		 * @param string $icon Inline SVG or an <img>.
		 */
		$icon = (string) Core::host()->filter( 'silvertrail_reopen_icon', self::ICON );
		return Core::host()->kses( $icon, self::allowed() );
	}

	/**
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed(): array {
		return array_fill_keys( self::SVG_TAGS, array_fill_keys( self::SVG_ATTRIBUTES, true ) )
			+ array( 'img' => array_fill_keys( array( 'src', 'alt', 'width', 'height', 'class' ), true ) );
	}
}
