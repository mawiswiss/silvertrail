<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Host;
use Silvertrail\Core\PhpHost;

/**
 * PhpHost with nothing but defaults around it, as a host without a CMS starts out.
 */
final class PlainHost implements Host {

	use PhpHost;

	/** @var array<string, string> */
	public array $files = array();

	public function __construct( private readonly string $root, public string $language = 'en' ) {
	}

	public function folder(): string {
		return $this->root;
	}

	protected function site_locale(): string {
		return $this->language;
	}

	public function filter( string $hook, mixed $value, mixed ...$args ): mixed {
		return $value;
	}

	public function has_filter( string $hook ): bool {
		return false;
	}

	public function action( string $hook, mixed ...$args ): void {
	}

	public function min_revision(): int {
		return 0;
	}

	public function config(): array {
		return array();
	}

	public function design(): array {
		return array( array(), array() );
	}

	public function cookie( string $name ): ?string {
		return null;
	}

	public function header( string $name ): ?string {
		return null;
	}

	public function cookie_suffix(): string {
		return '';
	}

	public function home_path(): string {
		return '/';
	}

	public function privacy_url(): string {
		return '';
	}

	public function scanning(): bool {
		return false;
	}

	public function file( array $names ): string {
		foreach ( $names as $name ) {
			if ( isset( $this->files[ $name ] ) ) {
				return $this->files[ $name ];
			}
		}
		return '';
	}

	public function wrong( string $source, string $message ): void {
	}

	public function ready(): bool {
		return true;
	}
}
