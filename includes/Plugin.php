<?php
/**
 * Main plugin bootstrap.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities;

use ZaniniSiteAbilities\Abilities\Registry;
use ZaniniSiteAbilities\Admin\SettingsPage;
use ZaniniSiteAbilities\Database\ChangeLogMigration_v2;
use ZaniniSiteAbilities\Database\ChangeLogTable;
use ZaniniSiteAbilities\Mcp\Server;

final class Plugin {

	private static ?self $instance = null;

	public const MIN_MCP_ADAPTER_VERSION = '0.5.0';

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function boot(): void {
		register_activation_hook( ZANINI_SITE_ABILITIES_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( ZANINI_SITE_ABILITIES_FILE, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function activate(): void {
		if ( ! $this->meets_requirements() ) {
			deactivate_plugins( plugin_basename( ZANINI_SITE_ABILITIES_FILE ) );
			wp_die(
				esc_html__( 'Zanini Site Abilities requires WordPress 6.9+ and the MCP Adapter plugin.', 'zanini-site-abilities' ),
				esc_html__( 'Plugin Activation Error', 'zanini-site-abilities' ),
				array( 'back_link' => true )
			);
		}

		ChangeLogTable::install();
		ChangeLogMigration_v2::migrate();
		update_option( 'zanini_site_abilities_version', ZANINI_SITE_ABILITIES_VERSION, false );
	}

	public function deactivate(): void {
		// Intentionally leave change log and approvals for audit trail.
	}

	public function init(): void {
		if ( ! $this->meets_requirements() ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>';
					esc_html_e( 'Zanini Site Abilities requires WordPress 6.9+ and the MCP Adapter plugin to be active.', 'zanini-site-abilities' );
					echo '</p></div>';
				}
			);
			return;
		}

		Registry::register_hooks();
		Server::register_hooks();

		$this->maybe_upgrade();
		$this->maybe_mcp_adapter_version_notice();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'zanini-site matrix', \ZaniniSiteAbilities\Cli\MatrixCommand::class );
		}

		if ( is_admin() ) {
			SettingsPage::register_hooks();
		}
	}

	public function meets_requirements(): bool {
		global $wp_version;

		if ( version_compare( $wp_version, '6.9', '<' ) ) {
			return false;
		}

		if ( ! function_exists( 'wp_register_ability' ) ) {
			return false;
		}

		if ( ! class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
			return false;
		}

		return true;
	}

	private function maybe_upgrade(): void {
		$installed = (string) get_option( 'zanini_site_abilities_version', '1.0.0' );

		if ( version_compare( $installed, '2.0.0', '<' ) ) {
			ChangeLogMigration_v2::migrate();
		}

		if ( version_compare( $installed, ZANINI_SITE_ABILITIES_VERSION, '<' ) ) {
			update_option( 'zanini_site_abilities_version', ZANINI_SITE_ABILITIES_VERSION, false );
		}
	}

	public static function mcp_adapter_version(): ?string {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		foreach ( $plugins as $plugin_file => $data ) {
			if ( str_contains( $plugin_file, 'mcp-adapter' ) || str_contains( strtolower( (string) ( $data['Name'] ?? '' ) ), 'mcp adapter' ) ) {
				return isset( $data['Version'] ) ? (string) $data['Version'] : null;
			}
		}

		return null;
	}

	private function maybe_mcp_adapter_version_notice(): void {
		if ( ! is_admin() ) {
			return;
		}

		$version = self::mcp_adapter_version();
		if ( null === $version || version_compare( $version, self::MIN_MCP_ADAPTER_VERSION, '>=' ) ) {
			return;
		}

		add_action(
			'admin_notices',
			static function () use ( $version ): void {
				echo '<div class="notice notice-warning"><p>';
				printf(
					/* translators: 1: installed version, 2: minimum version */
					esc_html__( 'Zanini Site Abilities recommends MCP Adapter %2$s or newer for full transport parity (installed: %1$s). Upgrade mcp-adapter for direct URL MCP clients.', 'zanini-site-abilities' ),
					esc_html( $version ),
					esc_html( self::MIN_MCP_ADAPTER_VERSION )
				);
				echo '</p></div>';
			}
		);
	}
}
