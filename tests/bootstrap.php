<?php
/**
 * PHPUnit bootstrap.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

$vendor = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( file_exists( $vendor ) ) {
	require_once $vendor;
} else {
	define( 'ZANINI_SITE_ABILITIES_PATH', dirname( __DIR__ ) . '/' );
	require_once dirname( __DIR__ ) . '/includes/autoload.php';
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
}

if ( ! function_exists( 'has_blocks' ) ) {
	function has_blocks( string $content ): bool {
		return str_contains( $content, '<!-- wp:' );
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public function __construct( private string $code = '', private string $message = '', private mixed $data = null ) {
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}
	}

	function is_wp_error( mixed $thing ): bool {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $capability ): bool {
		return true;
	}
}
