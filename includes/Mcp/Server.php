<?php
/**
 * Custom MCP server exposing zanini-site abilities as direct tools.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Mcp;

use ZaniniSiteAbilities\Abilities\Registry;

final class Server {

	public static function register_hooks(): void {
		add_action( 'mcp_adapter_init', array( self::class, 'register_server' ) );
	}

	/**
	 * @param mixed $adapter MCP adapter instance.
	 */
	public static function register_server( $adapter ): void {
		if ( ! is_object( $adapter ) || ! method_exists( $adapter, 'create_server' ) ) {
			return;
		}

		$error_handler = '\WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler';
		$observability = '\WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler';
		$transport     = '\WP\MCP\Transport\HttpTransport';

		if ( ! class_exists( $transport ) || ! class_exists( $error_handler ) ) {
			return;
		}

		$adapter->create_server(
			'zanini-site-mcp',
			'zanini-site',
			'mcp',
			'Zanini Site Management',
			'Agent tools for WordPress site administration and audit remediation',
			ZANINI_SITE_ABILITIES_VERSION,
			array( $transport ),
			$error_handler,
			class_exists( $observability ) ? $observability : null,
			Registry::mcp_public_ability_names(),
			array(),
			array()
		);
	}
}
