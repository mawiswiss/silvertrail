<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * The parts of a Host that PHP alone does: escaping, the strings in core/translations, the templates,
 * and what core saves, as JSON files in folder().
 */
trait PhpHost {

	private ?string $forced = null;

	/** @var array<string, array<string, string>> */
	private array $strings = array();

	/**
	 * Where the host keeps what core saves and the consent records.
	 */
	abstract public function folder(): string;

	/**
	 * The site's language while no other is forced.
	 */
	abstract protected function site_locale(): string;

	/**
	 * @param list<string> $names
	 */
	abstract public function file( array $names ): string;

	public function option( string $name, mixed $fallback = null ): mixed {
		$file  = $this->stored_file( $name );
		$value = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		return $value ?? $fallback;
	}

	public function save( string $name, mixed $value, bool $autoload ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- a file has no autoload.
		$file = $this->stored_file( $name );
		if ( ! is_dir( dirname( $file ) ) ) {
			mkdir( dirname( $file ), 0775, true );
		}
		file_put_contents( $file, (string) json_encode( $value ), LOCK_EX );
	}

	public function translate( string $text ): string {
		return $this->strings( $this->locale() )[ $text ] ?? $text;
	}

	public function translate_plural( string $single, string $plural, int $number ): string {
		return $this->translate( 1 === $number ? $single : $plural );
	}

	public function locale(): string {
		return $this->forced ?? $this->site_locale();
	}

	public function in_locale( string $locale, callable $callback ): mixed {
		$previous     = $this->forced;
		$this->forced = $locale;
		try {
			return $callback();
		} finally {
			$this->forced = $previous;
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

	/**
	 * The site's own copy of the template wins over the shared one.
	 */
	public function render( string $template, array $args ): string {
		$file = $this->file( array( "{$template}.php" ) );
		$file = '' !== $file ? $file : dirname( __DIR__, 2 ) . "/templates/{$template}.php";
		ob_start();
		( static function ( string $file, array $args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the template reads $args.
			include $file;
		} )( $file, $args );
		return (string) ob_get_clean();
	}

	private function stored_file( string $name ): string {
		return $this->folder() . '/' . preg_replace( '/[^a-z0-9_-]/', '', strtolower( $name ) ) . '.json';
	}

	/**
	 * @return array<string, string>
	 */
	private function strings( string $locale ): array {
		$language = strtolower( substr( $locale, 0, 2 ) );
		if ( ! isset( $this->strings[ $language ] ) ) {
			$file                       = dirname( __DIR__ ) . "/translations/{$language}.php";
			$strings                    = is_file( $file ) ? include $file : array();
			$this->strings[ $language ] = is_array( $strings ) ? $strings : array();
		}
		return $this->strings[ $language ];
	}
}
