<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Silvertrail\Kirby\Output;
use Silvertrail\Kirby\StylingBrief;

final class StylingBriefTest extends TestCase {

	public function test_every_wordpress_phrase_it_rewords_is_still_in_the_shared_brief(): void {
		$shared = (string) file_get_contents( dirname( __DIR__, 3 ) . '/docs/styling.md' );

		foreach ( array_keys( StylingBrief::WORDING ) as $phrase ) {
			$this->assertStringContainsString( $phrase, $shared, 'docs/styling.md changed, so update StylingBrief::WORDING.' );
		}
	}

	public function test_the_brief_speaks_of_kirby_and_this_site(): void {
		mkdir( $this->root . '/site/silvertrail', 0777, true );
		file_put_contents( $this->root . '/site/silvertrail/silvertrail.css', '.silvertrail { --silvertrail-radius: 0; }' );
		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'layout' => 'bar',
						'design' => array( 'accent' => '#ffcc00' ),
					),
				),
			)
		);

		$text = ( new StylingBrief( $this->host(), new Output( kirby(), $this->host() ) ) )->text();

		$this->assertStringNotContainsString( 'WordPress', $text );
		$this->assertStringNotContainsString( '--wp--', $text );
		$this->assertStringContainsString( '/* site/silvertrail/silvertrail.css */', $text );
		$this->assertStringContainsString( '- Position: bar across the top, appearance: light', $text );
		$this->assertStringContainsString( '--silvertrail-accent: #ffcc00; --silvertrail-on-accent: #111111', $text );
		$this->assertStringContainsString( "```css\n.silvertrail { --silvertrail-radius: 0; }\n```", $text );
		$this->assertStringEndsWith( "## What I want\n\n", $text );
	}

	public function test_the_sites_own_stylesheet_comes_after_the_defaults(): void {
		mkdir( $this->root . '/site/silvertrail', 0777, true );
		file_put_contents( $this->root . '/site/silvertrail/silvertrail.css', '.silvertrail { content: "</style>"; }' );
		$this->app();

		$html = ( new Output( kirby(), $this->host() ) )->page( '<!doctype html><html><head></head><body></body></html>' );

		$this->assertMatchesRegularExpression( '#silvertrail\.css"><style id="silvertrail-site">\.silvertrail \{ content: "<\\\\/style>"; \}</style>#', $html );
	}
}
