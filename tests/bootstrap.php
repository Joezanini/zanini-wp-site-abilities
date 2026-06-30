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

/** @var array<string, array<int, array{0: callable, 1: int, 2: int}>> */
$GLOBALS['zanini_test_filters'] = $GLOBALS['zanini_test_filters'] ?? array();

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): true {
		$GLOBALS['zanini_test_filters'][ $hook ][] = array( $callback, $priority, $accepted_args );
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
		if ( empty( $GLOBALS['zanini_test_filters'][ $hook ] ) ) {
			return $value;
		}

		foreach ( $GLOBALS['zanini_test_filters'][ $hook ] as $filter ) {
			$callback      = $filter[0];
			$accepted_args = $filter[2];
			$value         = $callback( $value, ...array_slice( $args, 0, max( 0, $accepted_args - 1 ) ) );
		}

		return $value;
	}
}

if ( ! function_exists( 'remove_all_filters' ) ) {
	function remove_all_filters( string $hook ): void {
		unset( $GLOBALS['zanini_test_filters'][ $hook ] );
	}
}
