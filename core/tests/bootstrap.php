<?php

declare(strict_types=1);

const SILVERTRAIL_CORE = true;

spl_autoload_register(
	static function ( string $class_name ): void {
		foreach ( array(
			'Silvertrail\\Core\\Tests\\' => __DIR__ . '/',
			'Silvertrail\\Core\\'        => dirname( __DIR__ ) . '/src/',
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

require dirname( __DIR__ ) . '/src/functions.php';
