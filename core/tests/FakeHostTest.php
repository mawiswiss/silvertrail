<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Host;

final class FakeHostTest extends TestCase {

	use HostContract;

	private string $folder = '';

	protected function tearDown(): void {
		if ( '' !== $this->folder ) {
			array_map( 'unlink', (array) glob( $this->folder . '/*' ) );
			rmdir( $this->folder );
		}
		parent::tearDown();
	}

	protected function contract_host(): Host {
		return $this->host;
	}

	protected function add_contract_filter( string $hook, callable $callback ): void {
		$this->host->filters[ $hook ][] = $callback;
	}

	protected function add_contract_action( string $hook, callable $callback ): void {
		$this->host->actions[ $hook ][] = $callback;
	}

	protected function set_contract_request( string $cookie, string $value, string $header, string $header_value ): void {
		$this->host->cookies[ $cookie ]                  = $value;
		$this->host->headers[ strtolower( $header ) ] = $header_value;
	}

	protected function add_contract_file( string $name, string $contents ): string {
		$this->folder = sys_get_temp_dir() . '/silvertrail-contract-' . uniqid();
		mkdir( $this->folder );
		file_put_contents( $this->folder . '/' . $name, $contents );
		$this->host->files[ $name ] = $this->folder . '/' . $name;
		return $this->folder . '/' . $name;
	}

	protected function expect_contract_wrong( string $source ): void {
	}

	protected function assert_contract_wrong( string $source, string $message ): void {
		$this->assertContains( array( $source, $message ), $this->host->wrong );
	}

	public function test_the_fake_switches_its_locale(): void {
		$this->assertSame( 'de_DE', $this->host->in_locale( 'de_DE', fn(): string => $this->host->locale() ) );
	}
}
