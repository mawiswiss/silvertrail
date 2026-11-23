<?php

declare(strict_types=1);

namespace Silvertrail\Tests;

use Silvertrail\Core\Host;
use Silvertrail\Core\Tests\HostContract;
use Silvertrail\WordPressHost;
use WP_UnitTestCase;

final class HostContractTest extends WP_UnitTestCase {

	use HostContract;

	private string $file = '';

	public function tear_down(): void {
		remove_all_filters( 'silvertrail_translation' );
		remove_all_actions( 'silvertrail_register' );
		remove_all_actions( 'silvertrail_recorded' );
		unset( $_COOKIE['silvertrail_contract'], $_SERVER['HTTP_SEC_GPC'] );
		delete_option( 'silvertrail_contract' );
		remove_all_filters( 'stylesheet_directory' );
		if ( '' !== $this->file ) {
			unlink( $this->file );
			rmdir( dirname( $this->file ) );
			rmdir( dirname( $this->file, 2 ) );
		}
		parent::tear_down();
	}

	protected function contract_host(): Host {
		return new WordPressHost();
	}

	protected function add_contract_filter( string $hook, callable $callback ): void {
		add_filter( $hook, $callback, 10, 2 );
	}

	protected function add_contract_action( string $hook, callable $callback ): void {
		add_action( $hook, $callback );
	}

	protected function set_contract_request( string $cookie, string $value, string $header, string $header_value ): void {
		$_COOKIE[ $cookie ] = wp_slash( $value );
		$_SERVER[ 'HTTP_' . strtoupper( str_replace( '-', '_', $header ) ) ] = $header_value;
	}

	protected function add_contract_file( string $name, string $contents ): string {
		$theme = get_temp_dir() . 'silvertrail-contract-' . wp_generate_password( 8, false );
		add_filter( 'stylesheet_directory', static fn(): string => $theme );
		wp_mkdir_p( $theme . '/silvertrail' );
		$this->file = $theme . '/silvertrail/' . $name;
		file_put_contents( $this->file, $contents );
		return $this->file;
	}

	protected function expect_contract_wrong( string $source ): void {
		$this->setExpectedIncorrectUsage( $source );
	}

	protected function assert_contract_wrong( string $source, string $message ): void {
	}
}
