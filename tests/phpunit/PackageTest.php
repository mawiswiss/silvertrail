<?php

declare(strict_types=1);

namespace Silvertrail\Tests;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use WP_UnitTestCase;

/**
 * The WordPress package leaves out the core files only other hosts use, so nothing it ships may use them.
 */
final class PackageTest extends WP_UnitTestCase {

	public function test_nothing_the_package_ships_uses_a_core_file_it_leaves_out(): void {
		$root     = dirname( SILVERTRAIL_FILE );
		$left_out = array();
		foreach ( (array) file( $root . '/.distignore', FILE_IGNORE_NEW_LINES ) as $line ) {
			if ( 1 === preg_match( '#^/core/src/(\w+)\.php$#', (string) $line, $found ) ) {
				$left_out[] = $found[1];
			}
		}
		$this->assertContains( 'Page', $left_out );

		$names   = implode( '|', $left_out );
		$pattern = "#(?:\\bnew\\s+|\\binstanceof\\s+|\\buse\\s+|\\\\)(?:{$names})\\b|\\b(?:{$names})::#";
		foreach ( $this->shipped( $root ) as $file ) {
			if ( in_array( basename( $file, '.php' ), $left_out, true ) && str_starts_with( $file, $root . '/core/src/' ) ) {
				continue;
			}
			$this->assertDoesNotMatchRegularExpression( $pattern, (string) file_get_contents( $file ), "{$file} uses a core file the WordPress package leaves out." );
		}
	}

	/**
	 * @return list<string>
	 */
	private function shipped( string $root ): array {
		$files = array( $root . '/silvertrail.php', $root . '/uninstall.php' );
		foreach ( array( 'includes', 'templates', 'blocks', 'core/src' ) as $folder ) {
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $folder ) ) as $file ) {
				if ( 'php' === $file->getExtension() ) {
					$files[] = $file->getPathname();
				}
			}
		}
		return $files;
	}
}
