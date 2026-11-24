<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Host;
use Silvertrail\Core\Markup;

/**
 * A host without a CMS: hooks, options and request data live in public arrays.
 */
final class FakeHost implements Host {

	/** @var array<string, list<callable>> */
	public array $filters = array();

	/** @var array<string, list<callable>> */
	public array $actions = array();

	/** @var array<string, mixed> */
	public array $options = array();

	/** @var array<string, mixed> */
	public array $config = array();

	/** @var array{0: array<string, string>, 1: array<string, string>} */
	public array $design = array( array(), array() );

	/** @var array<string, array<string, string>> Locale => English => translation. */
	public array $translations = array();

	/** @var array<string, string> */
	public array $cookies = array();

	/** @var array<string, string> */
	public array $headers = array();

	/** @var array<string, string> Name => path. */
	public array $files = array();

	/** @var list<array{0: string, 1: string}> */
	public array $wrong = array();

	public string $current_locale = 'en_US';

	public string $suffix = '';

	public string $path = '';

	public string $privacy = '';

	public bool $scan = false;

	public int $minimum = 0;

	public function filter( string $hook, mixed $value, mixed ...$args ): mixed {
		foreach ( $this->filters[ $hook ] ?? array() as $callback ) {
			$value = $callback( $value, ...$args );
		}
		return $value;
	}

	public function has_filter( string $hook ): bool {
		return array() !== ( $this->filters[ $hook ] ?? array() ) || array() !== ( $this->actions[ $hook ] ?? array() );
	}

	public function action( string $hook, mixed ...$args ): void {
		foreach ( $this->actions[ $hook ] ?? array() as $callback ) {
			$callback( ...$args );
		}
	}

	public function option( string $name, mixed $fallback = null ): mixed {
		return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
	}

	public function save( string $name, mixed $value, bool $autoload ): void {
		$this->options[ $name ] = $value;
	}

	public function min_revision(): int {
		return $this->minimum;
	}

	public function config(): array {
		return $this->config;
	}

	public function design(): array {
		return $this->design;
	}

	public function translate( string $text ): string {
		return $this->translations[ $this->current_locale ][ $text ] ?? $text;
	}

	public function translate_plural( string $single, string $plural, int $number ): string {
		return $this->translate( 1 === $number ? $single : $plural );
	}

	public function locale(): string {
		return $this->current_locale;
	}

	public function in_locale( string $locale, callable $callback ): mixed {
		$previous             = $this->current_locale;
		$this->current_locale = $locale;
		try {
			return $callback();
		} finally {
			$this->current_locale = $previous;
		}
	}

	public function html( string $text ): string {
		return Markup::escape( $text );
	}

	public function attr( string $text ): string {
		return Markup::escape( $text );
	}

	public function url( string $url ): string {
		return Markup::url( $url );
	}

	public function kses( string $html, array $allowed ): string {
		return Markup::clean( $html, $allowed );
	}

	public function url_part( string $url, int $component ): ?string {
		$part = parse_url( $url, $component );
		return is_string( $part ) ? $part : null;
	}

	public function cookie( string $name ): ?string {
		return $this->cookies[ $name ] ?? null;
	}

	public function header( string $name ): ?string {
		return $this->headers[ strtolower( $name ) ] ?? null;
	}

	public function cookie_suffix(): string {
		return $this->suffix;
	}

	public function home_path(): string {
		return $this->path;
	}

	public function privacy_url(): string {
		return $this->privacy;
	}

	public function scanning(): bool {
		return $this->scan;
	}

	public function file( array $names ): string {
		foreach ( $names as $name ) {
			if ( isset( $this->files[ $name ] ) ) {
				return $this->files[ $name ];
			}
		}
		return '';
	}

	public function render( string $template, array $args ): string {
		ob_start();
		( static function ( string $file, array $args ): void {
			include $file;
		} )( dirname( __DIR__, 2 ) . "/templates/{$template}.php", $args );
		return (string) ob_get_clean();
	}

	public function wrong( string $source, string $message ): void {
		$this->wrong[] = array( $source, $message );
	}

	public function ready(): bool {
		return true;
	}
}
