<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

final class TextField extends \Kirby\Form\Field\TextField {
	use Locked;

	public function toFormValue(): mixed {
		return $this->shows_code() ? $this->shown : parent::toFormValue();
	}

	public function toStoredValue(): mixed {
		return $this->locked() ? $this->kept() : parent::toStoredValue();
	}
}
