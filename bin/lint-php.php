<?php
/**
 * Lints every PHP file in the theme with `php -l`, skipping vendor/ and node_modules/.
 *
 * Run through `composer run lint:php`. It lives in a file because the previous
 * inline `@php -r "..."` script was expanded by the shell (`$it` became empty)
 * and failed with a parse error on every Linux CI run.
 *
 * Development tooling only: it refuses to run outside the command line, so it
 * does nothing if it is ever served over the web.
 *
 * @package spotlight-theme-2026
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$root     = dirname( __DIR__ );
$skip     = array( '/vendor/', '/node_modules/', '/.git/' );
$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
$linted   = 0;

foreach ( $iterator as $file ) {
	if ( $file->isDir() || 'php' !== $file->getExtension() ) {
		continue;
	}

	// Match the skip list against the path inside the theme, not the absolute
	// path, so a checkout under a parent folder named "vendor" is still linted.
	$relative = '/' . str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );

	foreach ( $skip as $fragment ) {
		if ( 0 === strpos( $relative, $fragment ) ) {
			continue 2;
		}
	}

	passthru( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $file->getPathname() ), $code );
	++$linted;

	if ( 0 !== $code ) {
		exit( $code );
	}
}

if ( 0 === $linted ) {
	fwrite( STDERR, 'PHP lint found no files to check.' . PHP_EOL );
	exit( 1 );
}

echo 'PHP lint passed (' . $linted . ' files)' . PHP_EOL;
