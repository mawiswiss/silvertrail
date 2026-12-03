<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Kirby\Panel\Assets;
use Silvertrail\Core\Scan;

/**
 * The Leak check for Panel users: a page of its own that opens the site's pages in frames, as the WordPress admin does.
 */
final class LeakCheck {

	/**
	 * Advice the WordPress texts give in WordPress terms.
	 */
	private const TEXTS = array(
		'sourceSettings' => 'Panel',
		'presetEmbed'    => 'Looks like %s. Turn it on in the Panel’s Privacy tab, and a placeholder shows until the visitor agrees.',
		'presetTracker'  => 'Looks like %s, added by a template or another plugin. Remove that code, then turn it on in the Panel’s Privacy tab with your ID, so Silvertrail holds it back.',
		'turnOn'         => 'Open the Privacy tab for %s',
		'script'         => 'A script with the ID “%s”. Mark it with data-silvertrail, and it waits for consent.',
		'scriptRaw'      => 'A script written straight into the page. Mark it with data-silvertrail, as the Kirby documentation shows, and it waits for consent.',
		'todoReload'     => '%s starts only after the page loads again. Gate it in the browser with data-silvertrail instead of silvertrail()->has(), and it starts at once.',
		'registered'     => '%s loads before the visitor chooses. A template or another plugin adds it directly, so Silvertrail cannot hold it back.',
	);

	public function __construct( private readonly App $kirby, private readonly KirbyHost $host ) {
	}

	/**
	 * Only users who may open the Panel see the services and the config.
	 */
	public function allowed(): bool {
		$user = $this->kirby->user();
		return null !== $user && true === $user->role()->permissions()->for( 'access', 'panel' );
	}

	public function login(): string {
		return $this->kirby->url( 'panel' ) . '/login';
	}

	/**
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$data          = Scan::data(
			rtrim( $this->kirby->url( 'index' ), '/' ) . '/',
			$this->kirby->url( 'panel' ) . '/site?tab=silvertrail',
			true,
			$this->kirby->site()->title()->value() ?? '',
			$this->host->locale()
		);
		$data['texts'] = self::TEXTS + $data['texts'];
		return $data;
	}

	public function page(): string {
		$plugin = $this->kirby->plugin( KirbyHost::PLUGIN );
		$asset  = static fn( string $file ): string => $plugin?->asset( $file )?->url() ?? '';
		ob_start();
		( static function ( array $view ): void {
			include dirname( __DIR__ ) . '/views/leak-check.php';
		} )(
			array(
				'data'   => $this->data(),
				'host'   => $this->host,
				'home'   => rtrim( $this->kirby->url( 'index' ), '/' ) . '/',
				'panel'  => $this->kirby->url( 'panel' ) . '/site?tab=silvertrail',
				'styles' => array( ...$this->panelStyles(), $asset( 'admin.css' ), $asset( 'leak-check.css' ) ),
				'theme'  => (string) $this->kirby->option( 'panel.theme', 'system' ),
				'script' => array( $asset( 'scan-findings.js' ), $asset( 'scan.js' ) ),
			)
		);
		return (string) ob_get_clean();
	}

	/**
	 * The Panel's own stylesheet and the site's panel.css, so the page takes the Panel's tokens and theme.
	 *
	 * @return list<string>
	 */
	private function panelStyles(): array {
		$assets = new Assets();
		$assets->link();
		$css = array_filter( $assets->css(), static fn( $key ): bool => 'index' === $key || str_starts_with( (string) $key, 'custom-' ), ARRAY_FILTER_USE_KEY );
		return array_values( $css );
	}
}
