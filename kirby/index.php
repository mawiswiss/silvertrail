<?php
/**
 * Silvertrail for Kirby: a consent and cookie banner. Nothing loads before yes.
 *
 * @package Silvertrail
 */

declare(strict_types=1);

use Kirby\Cms\App as Kirby;
use Kirby\Http\Response;
use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;
use Silvertrail\Kirby\KirbyHost;
use Silvertrail\Kirby\Output;
use Silvertrail\Kirby\Records;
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
					$since    = kirby()->option( KirbyHost::PREFIX . '.gpcSince' );
					if ( is_string( $since ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $since ) ) {
						$resource['lastUpdate'] = $since;
					}
					return Response::json( $resource );
				},
			),
		),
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
			'silvertrail:validate' => array(
				'description' => 'Checks the Silvertrail config of this site.',
				'args'        => array(),
				'command'     => function ( $cli ): void {
					$services = Config::get()['services'];
					Settings::all();
					Texts::all();
					$problems = KirbyHost::problems();
					foreach ( $problems as $problem ) {
						$cli->error( $problem[1] );
					}
					if ( array() === $problems ) {
						$cli->success( sprintf( 'The config is fine. Silvertrail knows %d services.', count( $services ) ) );
					}
					$cli->out( Core::license() . ' ' . Core::LICENSE_URL );
				},
			),
		),
	)
);
