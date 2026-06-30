<?php
/**
 * Administration v2.1: deactivate plugin.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Administration;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class DeactivatePlugin {

	public const NAME = 'zanini-site/deactivate-plugin';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['plugin_file'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Deactivate Plugin', 'zanini-site-abilities' ),
				'description'         => __( 'Deactivate a named plugin.', 'zanini-site-abilities' ),
				'category'            => 'administration',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'plugin_file' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'activate_plugins' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute( $input ) {
		$input = is_array( $input ) ? $input : array();
		$gate  = new AdminWriteGate();
		$check = $gate->validate( $input, 'activate_plugins', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$file = (string) ( $input['plugin_file'] ?? '' );
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$dry_run = $gate->is_dry_run( $input );
		if ( ! $dry_run ) {
			deactivate_plugins( $file );
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'plugin', 0, 'active', 'inactive', array( array( 'field' => 'plugin_file', 'value' => $file ) ), true );
	}
}
