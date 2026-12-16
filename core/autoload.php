<?php
/**
 * SaaS Core — minimal PSR-4-style autoloader for the SaasCore\...
 * namespace, so products don't need Composer just to load this
 * package. A product includes this once in its own bootstrap.php.
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'SaasCore\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$path     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_file( $path ) ) {
			require $path;
		}
	}
);
