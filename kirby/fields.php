<?php
/**
 * Kirby's toggles, toggle, number and text fields, with a `shown` value for a field that is locked or was never saved.
 * Kirby shows only what the content holds, so a locked field would show the Panel's value rather than the one from code.
 * The revision field shows the live revision and opens the Ask everyone again dialog.
 *
 * @package Silvertrail
 */

declare(strict_types=1);

use Kirby\Form\Field;

$types = array();
foreach ( array( 'toggles', 'toggle', 'number', 'text' ) as $base ) {
	$types[ 'silvertrail-' . $base ] = array(
		'extends'  => $base,
		'props'    => array(
			'shown' => function ( mixed $shown = null ): mixed {
				return $shown;
			},
		),
		'computed' => array(
			'value' => function () use ( $base ): mixed {
				$raw = $this->props['value'] ?? null;
				if ( null !== $this->shown && ( $this->disabled || in_array( $raw, array( null, '', false ), true ) ) ) {
					return $this->shown;
				}
				$value = Field::load( $base )['computed']['value'] ?? null;
				return $value instanceof Closure ? $value->call( $this ) : $this->value;
			},
		),
		// A locked field keeps what the Panel stored, so the Panel's choice returns once code lets go.
		'save'     => function ( mixed $value ) use ( $base ): mixed {
			if ( $this->disabled && null !== $this->shown ) {
				$raw = $this->props['value'] ?? '';
				return is_bool( $raw ) ? '' : $raw;
			}
			$save = Field::load( $base )['save'] ?? true;
			return $save instanceof Closure ? $save->call( $this, $value ) : $value;
		},
	);
}

$types['silvertrail-revision'] = array(
	'props' => array(
		'revision' => function ( int $revision = 1 ): int {
			return $revision;
		},
	),
	'save'  => false,
);

return $types;
