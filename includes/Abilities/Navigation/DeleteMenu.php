<?php
/**
 * Navigation: delete menu.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Navigation;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class DeleteMenu {

	public const NAME = 'zanini-site/delete-menu';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id'] = array( 'type' => 'integer' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Delete Menu', 'zanini-site-abilities' ),
				'description'         => __( 'Delete a navigation menu.', 'zanini-site-abilities' ),
				'category'            => 'navigation',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'id' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_theme_options' ),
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
		$check = $gate->validate( $input, 'edit_theme_options', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$menu = get_term( (int) ( $input['id'] ?? 0 ), 'nav_menu' );
		if ( ! $menu instanceof \WP_Term ) {
			return new \WP_Error( 'not_found', __( 'Menu not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$dry_run = $gate->is_dry_run( $input );
		if ( ! $dry_run ) {
			$result = wp_delete_term( (int) $menu->term_id, 'nav_menu' );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'menu', (int) $menu->term_id, $menu->slug, 'deleted', array(), true );
	}
}
