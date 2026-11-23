<?php
/**
 * Silvertrail for Kirby: a consent and cookie banner. Nothing loads before yes.
 *
 * @package Silvertrail
 */

declare(strict_types=1);

use Kirby\Cms\App as Kirby;
use Kirby\Exception\PermissionException;
use Kirby\Http\Response;
use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Leaks;
use Silvertrail\Core\Settings;
use Silvertrail\Kirby\KirbyHost;
use Silvertrail\Kirby\LeakCheck;
use Silvertrail\Kirby\Output;
use Silvertrail\Kirby\Records;
use Silvertrail\Kirby\StylingBrief;
use Silvertrail\Kirby\Visitor;

const SILVERTRAIL_CORE = true;

spl_autoload_register(
	static function ( string $class_name ): void {
		foreach ( array(
			'Silvertrail\\Kirby\\' => __DIR__ . '/src/',
			'Silvertrail\\Core\\'  => __DIR__ . '/core/src/',
		) as $prefix => $dir ) {
			if ( str_starts_with( $class_name, $prefix ) ) {
				$path = $dir . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $path ) ) {
					require $path;
				}
				return;
			}
		}
	}
);

require_once __DIR__ . '/core/src/functions.php';

if ( ! function_exists( 'silvertrail' ) ) {
	function silvertrail(): Visitor {
		return new Visitor();
	}
}

// Kirby binds hooks, routes and commands to its own objects, so none of these closures is static.
Kirby::plugin(
	KirbyHost::PLUGIN,
	array(
		'hooks'    => array(
			// Kirby binds hooks to the app it is building, which kirby() may not return yet.
			'system.loadPlugins:after' => function (): void {
				Core::boot( new KirbyHost( $this ) );
			},
			'page.render:after'        => function ( string $contentType, string $html ): string {
				if ( 'html' !== $contentType ) {
					return $html;
				}
				$host = Core::host();
				return $host instanceof KirbyHost ? ( new Output( $this, $host ) )->page( $html ) : $html;
			},
		),
		'routes'   => array(
			array(
				'pattern' => 'silvertrail/leak-check',
				'action'  => function () {
					$host = Core::host();
					if ( ! $host instanceof KirbyHost ) {
						return $this->next();
					}
					$check = new LeakCheck( kirby(), $host );
					if ( ! $check->allowed() ) {
						return Response::redirect( $check->login() );
					}
					return new Response( $check->page(), 'text/html', 200, array( 'Cache-Control' => 'no-store' ) );
				},
			),
			array(
				'pattern' => 'silvertrail/record',
				'method'  => 'POST',
				'action'  => function () {
					$host    = Core::host();
					$records = $host instanceof KirbyHost ? new Records( kirby(), $host ) : null;
					if ( null === $records || ! $records->listening() ) {
						return $this->next();
					}
					return new Response( '', 'text/plain', $records->receive( kirby()->request()->body()->contents() ) );
				},
			),
			array(
				'pattern' => '.well-known/gpc.json',
				'action'  => function () {
					if ( ! Settings::get( 'enabled' ) || ! Settings::get( 'gpc' ) ) {
						return $this->next();
					}
					$resource = array( 'gpc' => true );
					$since    = kirby()->option( KirbyHost::PREFIX . '.gpc_since' );
					if ( is_string( $since ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $since ) ) {
						$resource['lastUpdate'] = $since;
					}
					return Response::json( $resource );
				},
			),
		),
		'areas'      => array(
			'site' => function (): array {
				return array(
					'dialogs' => array(
						'silvertrail/ask-again' => array(
							'load'   => function (): array {
								return array(
									'component' => 'k-text-dialog',
									'props'     => array(
										'text'         => 'Every visitor is asked again on their next page view, as if they had never chosen. Silvertrail does this by itself when services are added or removed. Use this after changing what a service does.',
										'submitButton' => array(
											'text'  => 'Ask everyone again',
											'icon'  => 'refresh',
											'theme' => 'notice',
										),
									),
								);
							},
							'submit' => function (): array {
								$host = Core::host();
								if ( ! $host instanceof KirbyHost || ! kirby()->site()->permissions()->can( 'update' ) ) {
									throw new PermissionException( message: 'You are not allowed to do this.' );
								}
								return array( 'message' => sprintf( 'Revision is now %d.', $host->ask_again() ) );
							},
						),
					),
				);
			},
		),
		'fields'     => require __DIR__ . '/fields.php',
		'blueprints' => array(
			'silvertrail/tab' => function (): array {
				$host = Core::host();
				return $host instanceof KirbyHost ? $host->panel()->tab() : array();
			},
		),
		'snippets' => array(
			'silvertrail/reopen' => __DIR__ . '/snippets/reopen.php',
		),
		'commands' => array(
			'silvertrail:services' => array(
				'description' => 'Lists the services Silvertrail knows, with their group and hosts.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$essential = Config::essential_ids();
					$rows      = array();
					foreach ( Config::get()['services'] as $id => $service ) {
						$rows[] = array(
							'id'      => $id,
							'group'   => $service['group'],
							'name'    => $service['name'],
							'consent' => in_array( $id, $essential, true ) ? 'not needed' : 'required',
							'hosts'   => implode( ' ', $service['hosts'] ),
						);
					}
					$cli->table( $rows );
				},
			),
			'silvertrail:settings' => array(
				'description' => 'Lists every setting, its value and whether code, the Panel or the default set it.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$rows = array();
					foreach ( array_diff_key( Settings::all(), array_flip( array( 'presets', 'texts' ) ) ) as $key => $value ) {
						$source = Settings::source( $key );
						$rows[] = array(
							'key'    => $key,
							'value'  => (string) json_encode( $value ),
							'source' => 'admin' === $source ? 'panel' : $source,
						);
					}
					$cli->table( $rows );
				},
			),
			'silvertrail:ask-again' => array(
				'description' => 'Asks every visitor again on their next page view.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$host = Core::host();
					if ( $host instanceof KirbyHost ) {
						$cli->success( sprintf( 'Revision is now %d.', $host->ask_again() ) );
					}
				},
			),
			'silvertrail:records' => array(
				'description' => 'Exports the consent records as CSV, or prunes the expired ones.',
				'args'        => array(
					'action' => array(
						'description'  => 'export or prune',
						'defaultValue' => 'export',
					),
					'file'   => array(
						'longPrefix'  => 'file',
						'description' => 'Write to this file instead of the standard output.',
					),
				),
				'command'     => function ( $cli ): void {
					$host = Core::host();
					if ( ! $host instanceof KirbyHost || ! Records::enabled() ) {
						$cli->error( 'Records are turned off.' );
						return;
					}
					$records = new Records( $cli->kirby(), $host );
					if ( 'prune' === $cli->arg( 'action' ) ) {
						$cli->success( sprintf( 'Pruned %d records.', $records->prune() ) );
						return;
					}
					$file   = is_string( $cli->arg( 'file' ) ) && '' !== $cli->arg( 'file' ) ? $cli->arg( 'file' ) : 'php://stdout';
					$handle = fopen( $file, 'w' );
					if ( false === $handle ) {
						$cli->error( "Cannot write to {$file}." );
						return;
					}
					$count = $records->export( $handle );
					fclose( $handle );
					if ( 'php://stdout' !== $file ) {
						$cli->success( sprintf( 'Exported %d records to %s.', $count, $file ) );
					}
				},
			),
			'silvertrail:html-check' => array(
				'description' => 'Lists what the HTML of each page loads from other hosts before consent. It runs no JavaScript.',
				'args'        => array(
					'pages' => array( 'description' => 'Page IDs, separated by commas. Defaults to the home page and the listed pages.' ),
					'url'   => array(
						'longPrefix'  => 'url',
						'description' => 'The site address, to tell its own files from others. Defaults to the url option.',
					),
				),
				'command'     => function ( $cli ): void {
					$kirby = $cli->kirby();
					$url   = is_string( $cli->arg( 'url' ) ) && '' !== $cli->arg( 'url' ) ? $cli->arg( 'url' ) : $kirby->url( 'index' );
					$own   = (string) parse_url( $url, PHP_URL_HOST );
					$ids   = is_string( $cli->arg( 'pages' ) ) && '' !== $cli->arg( 'pages' ) ? explode( ',', $cli->arg( 'pages' ) ) : null;
					$pages = null === $ids
						? array_merge( array( $kirby->site()->homePage() ), $kirby->site()->children()->listed()->not( $kirby->site()->homePage() )->values() )
						: array_map( static fn( string $id ) => $kirby->page( trim( $id ) ), $ids );
					$total = 0;
					foreach ( $pages as $index => $page ) {
						if ( null === $page ) {
							$cli->error( 'No page ' . trim( (string) $ids[ $index ] ) . '.' );
							continue;
						}
						$found  = Leaks::html( $page->render(), $own );
						$total += count( $found );
						$cli->out( $page->id() . ': ' . ( array() === $found ? 'nothing from other hosts' : count( $found ) . ' from other hosts' ) );
						foreach ( $found as $item ) {
							$service = null === $item['service'] ? 'listed by no service' : 'listed as ' . Config::get()['services'][ $item['service'] ]['name'];
							$cli->out( "  {$item['tag']} from {$item['host']}, {$service}" );
						}
					}
					$cli->out( 'This reads the HTML only, so it cannot see what scripts load once they run. The Leak check in a browser can: ' . rtrim( $kirby->url( 'index' ), '/' ) . '/silvertrail/leak-check' );
					if ( 0 === $total ) {
						$cli->success( 'Nothing in the HTML loads from another host before consent.' );
					}
				},
			),
			'silvertrail:styling-brief' => array(
				'description' => 'Prints a brief for an AI to write site/silvertrail/silvertrail.css. Add what you want at its end.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$host = Core::host();
					if ( $host instanceof KirbyHost ) {
						$cli->out( ( new StylingBrief( $host, new Output( $cli->kirby(), $host ) ) )->text() );
					}
				},
			),
			'silvertrail:validate' => array(
				'description' => 'Checks the Silvertrail config of this site.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$host = Core::host();
					if ( ! $host instanceof KirbyHost ) {
						return;
					}
					$report = Core::check( $host->locales() );
					foreach ( $report['notes'] as $note ) {
						$cli->out( $note );
					}
					foreach ( $report['problems'] as $problem ) {
						$cli->error( $problem );
					}
					if ( array() === $report['problems'] ) {
						$cli->success( sprintf( 'The config is fine. Silvertrail knows %d services.', $report['services'] ) );
					}
					$cli->out( Core::license() . ' ' . Core::LICENSE_URL );
				},
			),
		),
	)
);
