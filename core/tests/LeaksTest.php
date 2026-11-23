<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Leaks;
use Silvertrail\Core\Settings;

final class LeaksTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_lists_what_the_markup_loads_from_other_hosts(): void {
		$html = '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=X">'
			. '<link rel="canonical" href="https://elsewhere.test/">'
			. '<script src="//cdn.example.test/a.js"></script>'
			. '<script src="/own.js"></script><script src="https://www.site.test/b.js"></script><script src="https://static.site.test/c.js"></script>'
			. '<img src="https://images.example.test/a.jpg" srcset="https://img2.example.test/a.jpg 2x">'
			. '<iframe src="https://www.youtube.com/embed/x"></iframe>';

		$this->assertSame(
			array(
				array( 'tag' => 'link', 'host' => 'fonts.googleapis.com', 'service' => null ),
				array( 'tag' => 'script', 'host' => 'cdn.example.test', 'service' => null ),
				array( 'tag' => 'img', 'host' => 'images.example.test', 'service' => null ),
				array( 'tag' => 'img', 'host' => 'img2.example.test', 'service' => null ),
				array( 'tag' => 'iframe', 'host' => 'youtube.com', 'service' => 'youtube' ),
			),
			Leaks::html( $html, 'site.test' )
		);
	}

	public function test_held_and_hidden_markup_does_not_count(): void {
		$html = '<script type="text/plain" data-silvertrail="youtube" src="https://www.youtube.com/a.js"></script>'
			. '<script type="application/ld+json">{"logo":"<img src=https://cdn.example.test/l.png>"}</script>'
			. '<script>var s = "<script src=https://cdn.example.test/x.js>";</script>'
			. '<template><iframe src="https://www.youtube.com/embed/x"></iframe></template>'
			. '<noscript><img src="https://px.example.test/p.gif"></noscript>'
			. '<!-- <script src="https://cdn.example.test/c.js"></script> -->';

		$this->assertSame( array(), Leaks::html( $html, 'site.test' ) );
	}
}
