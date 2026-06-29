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
use ZaniniSiteAbilities\Database\ChangeLogTable;
use ZaniniSiteAbilities\Mcp\Server;

final class Plugin {

	private static ?self $instance = null;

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
}
