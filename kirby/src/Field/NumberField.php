<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

final class NumberField extends \Kirby\Form\Field\NumberField {
	use Locked;

	public function toFormValue(): mixed {
		return $this->shows_code() ? $this->shown : parent::toFormValue();
	}

	public function toStoredValue(): float|string {
		return $this->locked() ? $this->kept() : parent::toStoredValue();
	}
}
