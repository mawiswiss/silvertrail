<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Payload;

/**
 * One site, set up in code the way each CMS does it, must give the same script data, banner and gated embed
 * on every host. WordPress is the reference: its suite writes a missing file in fixtures/same, and every other
 * host compares against it. Delete a file and run the WordPress suite to take a deliberate change.
 *
 * @phpstan-type Site array{settings: array<string, mixed>, services: array<string, array<string, mixed>>, texts: array<string, string>, privacy: string}
 */
trait SameOnEveryHost {

	/**
	 * Sets up the site the way a developer on this CMS does it in code.
	 *
	 * @param Site $site
	 */
	abstract protected function same_site( array $site ): void;

	abstract protected function same_banner(): string;

	abstract protected function same_gate( string $html ): string;

	protected function same_reference(): bool {
		return false;
	}

	public function test_same_script_data_on_every_host(): void {
		$this->same_site( self::same_config() );
		$this->assert_same_as_reference( 'payload.json', (string) json_encode( Payload::data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
	}

	public function test_same_banner_on_every_host(): void {
		$this->same_site( self::same_config() );
		$this->assert_same_as_reference( 'banner.html', Canonical::html( $this->same_banner() ) );
	}

	public function test_same_gated_embed_on_every_host(): void {
		$this->same_site( self::same_config() );
		$this->assert_same_as_reference(
			'embed.html',
			Canonical::html( $this->same_gate( '<p>Watch this.</p><iframe title="A &amp; B" src="https://www.youtube.com/embed/abc?x=1&amp;y=2" width="560" height="315" style="border:0" allowfullscreen></iframe><iframe src="https://example.test/own"></iframe>' ) )
		);
	}

	/**
	 * @return Site
	 */
	protected static function same_config(): array {
		return array(
			'settings' => array(
				'layout'         => 'box',
				'appearance'     => 'dark',
				'require_choice' => true,
				'expiry_months'  => 3,
				'gpc'            => false,
				'trail'          => false,
			),
			'services' => array(
				'google-analytics' => array( 'tag_id' => 'G-SAME0001' ),
				'hubspot'          => array(
					'group'       => 'marketing',
					'name'        => 'HubSpot',
					'provider'    => 'HubSpot, Inc.',
					'purpose'     => 'Tracks form conversions & visits.',
					'privacy_url' => 'https://legal.hubspot.com/privacy-policy?a=1&b=2',
					'hosts'       => array( 'js.hs-scripts.com' ),
				),
			),
			'texts'    => array(
				'accept_all' => 'Yes & go',
				'intro'      => 'We use cookies &amp; similar <b>things</b>.',
			),
			'privacy'  => 'https://example.test/privacy?a=1&b=2',
		);
	}

	private function assert_same_as_reference( string $name, string $actual ): void {
		$file = __DIR__ . '/fixtures/same/' . $name;
		if ( ! is_file( $file ) && $this->same_reference() ) {
			if ( ! is_dir( dirname( $file ) ) ) {
				mkdir( dirname( $file ), 0777, true );
			}
			file_put_contents( $file, $actual );
			$this->markTestIncomplete( "Wrote {$name} from the reference host." );
		}
		$this->assertFileExists( $file, 'Run the WordPress suite to write the reference.' );
		$this->assertSame( (string) file_get_contents( $file ), $actual, "{$name} differs from what WordPress gives." );
	}
}
