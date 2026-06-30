<?php
/**
 * Navigation: manage menu items.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Navigation;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class ManageMenuItems {

	public const NAME = 'zanini-site/manage-menu-items';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['menu_id']    = array( 'type' => 'integer' );
		$props['operations'] = array( 'type' => 'array', 'items' => array( 'type' => 'object' ) );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Manage Menu Items', 'zanini-site-abilities' ),
				'description'         => __( 'Add, update, delete, or reorder menu items.', 'zanini-site-abilities' ),
				'category'            => 'navigation',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'menu_id', 'operations' ) ),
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

		$menu = get_term( (int) ( $input['menu_id'] ?? 0 ), 'nav_menu' );
		if ( ! $menu instanceof \WP_Term ) {
			return new \WP_Error( 'not_found', __( 'Menu not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$operations = (array) ( $input['operations'] ?? array() );
		$dry_run    = $gate->is_dry_run( $input );
		$changes    = array();

		if ( ! $dry_run ) {
			foreach ( $operations as $op ) {
				if ( ! is_array( $op ) ) {
					continue;
				}
				$action = (string) ( $op['action'] ?? '' );
				switch ( $action ) {
					case 'add':
						$item_id = wp_update_nav_menu_item(
							(int) $menu->term_id,
							0,
							array(
								'menu-item-title'  => (string) ( $op['title'] ?? '' ),
								'menu-item-url'    => (string) ( $op['url'] ?? '' ),
								'menu-item-status' => 'publish',
								'menu-item-type'   => 'custom',
							)
						);
						$changes[] = array( 'action' => 'add', 'item_id' => (string) $item_id );
						break;
					case 'update':
						$item_id = (int) ( $op['item_id'] ?? 0 );
						if ( $item_id > 0 ) {
							wp_update_nav_menu_item(
								(int) $menu->term_id,
								$item_id,
								array(
									'menu-item-title' => (string) ( $op['title'] ?? '' ),
									'menu-item-url'   => (string) ( $op['url'] ?? '' ),
								)
							);
							$changes[] = array( 'action' => 'update', 'item_id' => (string) $item_id );
						}
						break;
					case 'delete':
						$item_id = (int) ( $op['item_id'] ?? 0 );
						if ( $item_id > 0 ) {
							wp_delete_post( $item_id, true );
							$changes[] = array( 'action' => 'delete', 'item_id' => (string) $item_id );
						}
						break;
					case 'reorder':
						$order = (array) ( $op['item_ids'] ?? array() );
						foreach ( $order as $position => $item_id ) {
							wp_update_post(
								array(
									'ID'         => (int) $item_id,
									'menu_order' => (int) $position,
								)
							);
						}
						$changes[] = array( 'action' => 'reorder', 'count' => (string) count( $order ) );
						break;
				}
			}
		}

		$updated_menu = get_term( (int) $menu->term_id, 'nav_menu' );

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'menu', (int) $menu->term_id, 'items', 'updated', $changes, true ),
			array( 'menu' => $updated_menu instanceof \WP_Term ? ListMenus::format_menu( $updated_menu ) : null )
		);
	}
}
