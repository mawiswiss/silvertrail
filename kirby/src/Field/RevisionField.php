<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Field;

use Kirby\Form\Field;
use Kirby\Form\Mixin;
use Kirby\Reflection\Attributes\Prop;

final class RevisionField extends Field {
	use Mixin\Disabled;
	use Mixin\Help;
	use Mixin\Label;

	#[Prop]
	protected int $revision = 1;

	public function revision(): int {
		return $this->revision;
	}
}
