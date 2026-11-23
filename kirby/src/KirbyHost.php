<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Silvertrail\Core\Config;
use Silvertrail\Core\Host;
use Silvertrail\Core\Settings;

/**
 * Core's view of Kirby. Settings and services come from the site's config, hooks from Kirby's own.
 */
final class KirbyHost implements Host {

	public const PLUGIN = 'mawiswiss/silvertrail';
	public const PREFIX = 'mawiswiss.silvertrail';

	/**
	 * Core hook => Kirby hook, the argument the hook returns, and the names of the others.
	 */
	private const HOOKS = array(
		'silvertrail_settings'      => array( 'silvertrail.settings', 'settings', array() ),
		'silvertrail_config'        => array( 'silvertrail.config', 'config', array() ),
		'silvertrail_texts'         => array( 'silvertrail.texts', 'texts', array() ),
		'silvertrail_translation'   => array( 'silvertrail.translation', 'translation', array( 'locale' ) ),
		'silvertrail_embed_actions' => array( 'silvertrail.embedActions', 'actions', array( 'service' ) ),
	);

	/** @var list<array{0: string, 1: string}> */
	private static array $problems = array();

	/** @var array<string, array<string, string>> */
	private array $strings = array();

	private ?string $forced = null;

	public function __construct( private readonly App $kirby ) {
	}

	/**
	 * What the config got wrong on this request.
	 *
	 * @return list<array{0: string, 1: string}>
	 */
	public static function problems(): array {
		return self::$problems;
	}

	public static function reset(): void {
		self::$problems = array();
	}

	public function filter( string $hook, mixed $value, mixed ...$args ): mixed {
		if ( ! isset( self::HOOKS[ $hook ] ) ) {
			return $value;
		}
		[ $name, $modify, $names ] = self::HOOKS[ $hook ];
		$arguments                 = array( $modify => $value );
		foreach ( $names as $index => $argument ) {
			$arguments[ $argument ] = $args[ $index ] ?? null;
		}
		return $this->kirby->apply( $name, $arguments, $modify );
	}

	public function has_filter( string $hook ): bool {
		$hooks = $this->kirby->extensions( 'hooks' );
		return isset( self::HOOKS[ $hook ] ) && array() !== ( $hooks[ self::HOOKS[ $hook ][0] ] ?? array() );
	}

	public function action( string $hook ): void {
		if ( 'silvertrail_register' !== $hook ) {
			return;
		}
		foreach ( (array) $this->setting( 'groups', array() ) as $id => $group ) {
			Config::register_group( (string) $id, (array) $group );
		}
		foreach ( (array) $this->setting( 'services', array() ) as $id => $service ) {
			Config::register_service( (string) $id, (array) $service );
		}
		$this->kirby->trigger( 'silvertrail.register' );
	}

	public function option( string $name, mixed $fallback = null ): mixed {
		if ( Settings::OPTION !== $name ) {
			return $fallback;
		}
		$settings = array();
		foreach ( array_keys( Settings::defaults() ) as $key ) {
			$value = $this->setting( $key );
			if ( null !== $value ) {
				$settings[ $key ] = $value;
			}
		}
		return $settings;
	}

	public function save( string $name, mixed $value, bool $autoload ): void {
	}

	public function revision(): ?int {
		return max( 1, (int) $this->setting( 'revision', 1 ) );
	}

	public function translate( string $text ): string {
		return $this->strings( $this->locale() )[ $text ] ?? $text;
	}

	public function translate_plural( string $single, string $plural, int $number ): string {
		return $this->translate( 1 === $number ? $single : $plural );
	}

	public function locale(): string {
		return $this->forced ?? $this->kirby->language()?->code() ?? (string) $this->setting( 'locale', 'en' );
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
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	public function attr( string $text ): string {
		return $this->html( $text );
	}

	public function url( string $url ): string {
		$scheme = parse_url( $url, PHP_URL_SCHEME );
		return null === $scheme || in_array( strtolower( (string) $scheme ), array( 'http', 'https', 'mailto' ), true ) ? $this->html( $url ) : '';
	}

	public function url_part( string $url, int $component ): ?string {
		$part = parse_url( $url, $component );
		return is_string( $part ) ? $part : null;
	}

	public function cookie( string $name ): ?string {
		// Tells Kirby's page cache that the answer depends on this cookie.
		$this->kirby->response()->usesCookie( $name );
		return isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
	}

	public function header( string $name ): ?string {
		$value = $this->kirby->request()->header( $name );
		return is_string( $value ) ? $value : null;
	}

	public function cookie_suffix(): string {
		return '';
	}

	public function home_path(): string {
		return (string) parse_url( $this->kirby->url( 'index' ), PHP_URL_PATH );
	}

	public function privacy_url(): string {
		return $this->link( $this->setting( 'privacy' ) );
	}

	/**
	 * A page ID or a URL from the config, as a URL.
	 */
	public function link( mixed $target ): string {
		if ( ! is_string( $target ) || '' === $target ) {
			return '';
		}
		if ( str_contains( $target, '://' ) || str_starts_with( $target, '/' ) ) {
			return $target;
		}
		return $this->kirby->page( $target )?->url() ?? '';
	}

	public function scanning(): bool {
		return false;
	}

	public function file( array $names ): string {
		foreach ( $names as $name ) {
			$path = $this->kirby->root( 'site' ) . '/silvertrail/' . $name;
			if ( is_file( $path ) ) {
				return $path;
			}
		}
		return '';
	}

	public function render( string $template, array $args ): string {
		$file = $this->file( array( "{$template}.php" ) );
		$file = '' !== $file ? $file : dirname( __DIR__ ) . "/templates/{$template}.php";
		ob_start();
		( static function ( string $file, array $args ): void {
			include $file;
		} )( $file, $args );
		return (string) ob_get_clean();
	}

	public function wrong( string $source, string $message ): void {
		self::$problems[] = array( $source, $message );
	}

	public function ready(): bool {
		return true;
	}

	public function setting( string $key, mixed $fallback = null ): mixed {
		return $this->kirby->option( self::PREFIX . '.' . $key, $fallback );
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
