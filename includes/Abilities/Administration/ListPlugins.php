<?php
/**
 * Administration v2.1: list plugins.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Administration;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class ListPlugins {

	public const NAME = 'zanini-site/list-plugins';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Plugins', 'zanini-site-abilities' ),
				'description'         => __( 'List installed plugins.', 'zanini-site-abilities' ),
				'category'            => 'administration',
				'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => array( AbilityRegistrar::class, 'can_read' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function execute( $input ): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = (array) get_option( 'active_plugins', array() );
		$items  = array();

		foreach ( get_plugins() as $file => $data ) {
			$items[] = array(
				'file'    => $file,
				'name'    => (string) ( $data['Name'] ?? '' ),
				'version' => (string) ( $data['Version'] ?? '' ),
				'active'  => in_array( $file, $active, true ),
			);
		}

		return array( 'plugins' => $items );
	}
}
