<?php
/**
 * Administration v2.1: update theme.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Administration;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class UpdateTheme {

	public const NAME = 'zanini-site/update-theme';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['theme_slug'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Theme', 'zanini-site-abilities' ),
				'description'         => __( 'Update a named theme.', 'zanini-site-abilities' ),
				'category'            => 'administration',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'theme_slug' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'update_themes' ),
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
		$check = $gate->validate( $input, 'update_themes', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$slug = (string) ( $input['theme_slug'] ?? '' );
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$skin     = new \Automatic_Upgrader_Skin();
			$upgrader = new \Theme_Upgrader( $skin );
			$result   = $upgrader->upgrade( $slug );
			if ( is_wp_error( $result ) || false === $result ) {
				return new \WP_Error( 'update_failed', __( 'Theme update failed.', 'zanini-site-abilities' ) );
			}
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'theme', 0, 'pending', 'updated', array( array( 'field' => 'theme_slug', 'value' => $slug ) ), true );
	}
}
