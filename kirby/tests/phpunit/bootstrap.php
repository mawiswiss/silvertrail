<?php

declare(strict_types=1);

$silvertrail_site = dirname( __DIR__, 3 ) . '/build/kirby-site';
if ( ! is_file( $silvertrail_site . '/kirby/bootstrap.php' ) || ! is_file( $silvertrail_site . '/site/plugins/silvertrail/index.php' ) ) {
	fwrite( STDERR, "Kirby is not set up. Run scripts/kirby-site.sh, or composer test:kirby.\n" );
	exit( 1 );
}

const SILVERTRAIL_KIRBY_PLUGINS = __DIR__ . '/../../../build/kirby-site/site/plugins';

require $silvertrail_site . '/kirby/bootstrap.php';
require dirname( __DIR__, 3 ) . '/core/tests/HostContract.php';
require dirname( __DIR__, 3 ) . '/core/tests/Canonical.php';
require dirname( __DIR__, 3 ) . '/core/tests/SameOnEveryHost.php';
require dirname( __DIR__, 3 ) . '/core/tests/SameAdminOnEveryHost.php';

spl_autoload_register(
	static function ( string $class_name ): void {
		if ( str_starts_with( $class_name, 'Silvertrail\\Kirby\\Tests\\' ) ) {
			require __DIR__ . '/' . substr( $class_name, strlen( 'Silvertrail\\Kirby\\Tests\\' ) ) . '.php';
		}
	}
);
