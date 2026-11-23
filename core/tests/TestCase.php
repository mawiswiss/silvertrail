<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use PHPUnit\Framework\TestCase as Base;
use Silvertrail\Core\Core;

abstract class TestCase extends Base {

	protected FakeHost $host;

	protected function setUp(): void {
		parent::setUp();
		$this->host = new FakeHost();
		Core::boot( $this->host );
		Core::reset();
	}
}
