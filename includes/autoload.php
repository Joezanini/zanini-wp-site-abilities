<?php
/**
 * PSR-4 style autoloader fallback when Composer vendor is not installed.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'ZaniniSiteAbilities\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = ZANINI_SITE_ABILITIES_PATH . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);
