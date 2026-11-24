<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Silvertrail\Core\Config;
use Silvertrail\Core\Host;
use Silvertrail\Core\Markup;
use Silvertrail\Core\Page;
use Silvertrail\Core\Scan;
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
		'silvertrail_design'        => array( 'silvertrail.design', 'design', array( 'mode' ) ),
		'silvertrail_reopen_icon'   => array( 'silvertrail.reopenIcon', 'icon', array() ),
	);

	/**
	 * Core action => Kirby hook, and the names of its arguments.
	 */
	private const ACTIONS = array(
		'silvertrail_register' => array( 'silvertrail.register', array() ),
		'silvertrail_recorded' => array( 'silvertrail.recorded', array( 'record' ) ),
	);

	/** @var array<string, array<string, string>> */
	private array $strings = array();

	private ?string $forced = null;

	/** @var array<string, mixed>|null */
	private ?array $stored = null;

	/** @var array<string, mixed>|null */
	private ?array $config = null;

	public function __construct( private readonly App $kirby ) {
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
		$name = self::HOOKS[ $hook ][0] ?? self::ACTIONS[ $hook ][0] ?? null;
		return null !== $name && array() !== ( $this->kirby->extensions( 'hooks' )[ $name ] ?? array() );
	}

	public function action( string $hook, mixed ...$args ): void {
		if ( ! isset( self::ACTIONS[ $hook ] ) ) {
			return;
		}
		[ $name, $names ] = self::ACTIONS[ $hook ];
		$arguments        = array();
		foreach ( $names as $index => $argument ) {
			$arguments[ $argument ] = $args[ $index ] ?? null;
		}
		$this->kirby->trigger( $name, $arguments );
	}

	/**
	 * The stored settings are what editors saved in the Panel's tab. What core keeps itself, such as the
	 * revision counter, is a JSON file in the data folder, because a write to the content would empty the page cache.
	 */
	public function option( string $name, mixed $fallback = null ): mixed {
		if ( Settings::OPTION === $name ) {
			return $this->stored ??= $this->panel()->settings();
		}
		$file  = $this->stored_file( $name );
		$value = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		return $value ?? $fallback;
	}

	public function save( string $name, mixed $value, bool $autoload ): void {
		$file = $this->stored_file( $name );
		if ( ! is_dir( dirname( $file ) ) ) {
			mkdir( dirname( $file ), 0775, true );
		}
		file_put_contents( $file, (string) json_encode( $value ), LOCK_EX );
	}

	public function min_revision(): int {
		return max( 0, (int) $this->setting( 'revision', 0 ) );
	}

	/**
	 * Raises the revision and empties the page cache, whose pages still carry the old one.
	 */
	public function ask_again(): int {
		$revision = Config::ask_again();
		$this->kirby->cache( 'pages' )->flush();
		return $revision;
	}

	/**
	 * Where Silvertrail keeps its records and its revision counter. Kirby's .htaccess keeps the site folder private.
	 */
	public function folder(): string {
		$folder = $this->setting( 'data_root' );
		return is_string( $folder ) && '' !== $folder ? rtrim( $folder, '/' ) : $this->kirby->root( 'logs' ) . '/silvertrail';
	}

	/**
	 * The parts of the config core stacks up. The rest under the prefix, such as the privacy page, is Kirby's own.
	 */
	public function config(): array {
		if ( null === $this->config ) {
			$this->config = array( 'settings' => array() );
			foreach ( array_keys( Settings::defaults() ) as $key ) {
				if ( null !== $this->setting( $key ) ) {
					$this->config['settings'][ $key ] = $this->setting( $key );
				}
			}
			foreach ( array( 'texts', 'design', 'groups', 'services' ) as $part ) {
				$this->config[ $part ] = (array) $this->setting( $part, array() );
			}
		}
		return $this->config;
	}

	/**
	 * Kirby has no theme.json. The design option takes its place and reaches core through config().
	 */
	public function design(): array {
		return array( array(), array() );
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

	/**
	 * Every language the site speaks.
	 *
	 * @return list<string>
	 */
	public function locales(): array {
		return $this->kirby->multilang() ? array_values( $this->kirby->languages()->codes() ) : array( $this->locale() );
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
		return null !== $this->setting( 'privacy' ) ? $this->link( $this->setting( 'privacy' ) ) : $this->panel()->page( 'privacy' );
	}

	public function imprint_url(): string {
		return null !== $this->setting( 'imprint' ) ? $this->link( $this->setting( 'imprint' ) ) : $this->panel()->page( 'imprint' );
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

	/**
	 * The Leak check opens pages with this parameter. Kirby's page cache skips any request with a query.
	 */
	public function scanning(): bool {
		return null !== $this->kirby->request()->query()->get( Scan::PARAM );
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

	/**
	 * Kirby has no notice of its own for this. The Panel tab and kirby silvertrail:validate list core's problems.
	 */
	public function wrong( string $source, string $message ): void {
	}

	public function ready(): bool {
		return true;
	}

	public function setting( string $key, mixed $fallback = null ): mixed {
		return $this->kirby->option( self::PREFIX . '.' . $key, $fallback );
	}

	public function panel(): Panel {
		return new Panel( $this->kirby, $this );
	}

	/**
	 * What Silvertrail adds to a rendered page, with its files from Kirby's media folder.
	 */
	public function page(): Page {
		return new Page(
			fn( string $file ): string => $this->kirby->plugin( self::PLUGIN )?->asset( $file )?->url() ?? '',
			rtrim( $this->kirby->url( 'index' ), '/' ) . '/silvertrail/record',
			$this->imprint_url(),
		);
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
