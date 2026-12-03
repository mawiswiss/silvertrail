<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

final class TogglesField extends \Kirby\Form\Field\TogglesField {
	use Locked;

	public function toFormValue(): mixed {
		return $this->shows_code() ? $this->shown : parent::toFormValue();
	}

	public function toStoredValue(): mixed {
		return $this->locked() ? $this->kept() : parent::toStoredValue();
	}
}
