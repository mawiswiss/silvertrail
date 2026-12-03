<?php
/**
 * The `shown` value of fields.php for Kirby 6's field classes.
 *
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

use Kirby\Reflection\Attributes\Prop;

trait Locked {

	#[Prop]
	protected mixed $shown = null;

	private mixed $stored = null;

	public function shown(): mixed {
		return $this->shown;
	}

	public function fill( mixed $value ): static {
		$this->stored = $value;
		return parent::fill( $value );
	}

	// Kirby 6 submits disabled fields too, so a locked field ignores what the Panel sends.
	public function submit( mixed $value ): static {
		return $this->locked() ? $this : parent::submit( $value );
	}

	private function locked(): bool {
		return null !== $this->shown && $this->isDisabled();
	}

	private function shows_code(): bool {
		return null !== $this->shown && ( $this->isDisabled() || in_array( $this->stored, array( null, '', false ), true ) );
	}

	// A locked field keeps what the Panel stored, so the Panel's choice returns once code lets go.
	private function kept(): string {
		return is_scalar( $this->stored ) && ! is_bool( $this->stored ) ? (string) $this->stored : '';
	}
}
