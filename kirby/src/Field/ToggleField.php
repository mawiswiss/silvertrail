<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

final class ToggleField extends \Kirby\Form\Field\ToggleField {
	use Locked;

	public function toFormValue(): bool {
		return $this->shows_code() ? self::toBool( $this->shown ) : parent::toFormValue();
	}

	public function toStoredValue(): string {
		return $this->locked() ? $this->kept() : parent::toStoredValue();
	}
}
