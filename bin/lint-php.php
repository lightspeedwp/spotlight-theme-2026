<?php
/**
 * Lints every PHP file in the theme with `php -l`, skipping vendor/ and node_modules/.
 *
 * Run through `composer run lint:php`. It lives in a file because the previous
 * inline `@php -r "..."` script was expanded by the shell (`$it` became empty)
 * and failed with a parse error on every Linux CI run.
 *
 * @package spotlight-theme-2026
 */

$root     = dirname( __DIR__ );
$skip     = array( DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR );
$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

foreach ( $iterator as $file ) {
	if ( $file->isDir() || 'php' !== $file->getExtension() ) {
		continue;
	}

	$path = $file->getPathname();

	foreach ( $skip as $fragment ) {
		if ( false !== strpos( $path, $fragment ) ) {
			continue 2;
		}
	}

	passthru( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $path ), $code );

	if ( 0 !== $code ) {
		exit( $code );
	}
}

echo 'PHP lint passed' . PHP_EOL;
