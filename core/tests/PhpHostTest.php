<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use PHPUnit\Framework\TestCase as Base;

final class PhpHostTest extends Base {

	private string $root;

	protected function setUp(): void {
		parent::setUp();
		$this->root = sys_get_temp_dir() . '/silvertrail-php-host-' . bin2hex( random_bytes( 4 ) );
	}

	protected function tearDown(): void {
		array_map( 'unlink', (array) glob( $this->root . '/*' ) );
		if ( is_dir( $this->root ) ) {
			rmdir( $this->root );
		}
		parent::tearDown();
	}

	public function test_what_core_saves_is_a_json_file_in_the_folder(): void {
		$host = new PlainHost( $this->root );

		$this->assertSame( 'none', $host->option( 'silvertrail_revision', 'none' ) );
		$host->save( 'silvertrail_revision', array( 'n' => 3 ), false );

		$this->assertSame( array( 'n' => 3 ), $host->option( 'silvertrail_revision' ) );
		$this->assertFileExists( $this->root . '/silvertrail_revision.json' );
	}

	public function test_german_comes_from_core_and_a_forced_locale_wins_until_the_callback_ends(): void {
		$host = new PlainHost( $this->root, 'de_CH' );

		$this->assertSame( 'Alle akzeptieren', $host->translate( 'Accept all' ) );
		$this->assertSame( 'Accept all', $host->in_locale( 'en', static fn(): string => $host->translate( 'Accept all' ) ) );
		$this->assertSame( 'de_CH', $host->locale() );
		$this->assertSame( 'Nothing like it', $host->translate( 'Nothing like it' ) );
	}

	public function test_the_sites_own_template_wins_over_the_shared_one(): void {
		$host = new PlainHost( $this->root );
		$this->assertStringContainsString( 'silvertrail-embed', $host->render( 'embed', $this->embed() ) );

		mkdir( $this->root );
		file_put_contents( $this->root . '/embed.php', '<p>Own <?= $args[\'service\'] ?></p>' );
		$host->files['embed.php'] = $this->root . '/embed.php';

		$this->assertSame( '<p>Own youtube</p>', $host->render( 'embed', $this->embed() ) );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function embed(): array {
		return array(
			'service' => 'youtube',
			'name'    => 'YouTube',
			'texts'   => array(
				'embed_text'     => 'From %s.',
				'embed_load'     => 'Load',
				'embed_remember' => 'Always %s',
			),
			'theme'   => 'light',
			'actions' => array(),
		);
	}
}
