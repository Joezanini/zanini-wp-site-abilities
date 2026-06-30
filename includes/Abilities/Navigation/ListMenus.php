<?php
/**
 * Navigation: list menus.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Navigation;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class ListMenus {

	public const NAME = 'zanini-site/list-menus';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Menus', 'zanini-site-abilities' ),
				'description'         => __( 'List navigation menus and items.', 'zanini-site-abilities' ),
				'category'            => 'navigation',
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
		$menus = wp_get_nav_menus();
		$items = array();

		foreach ( $menus as $menu ) {
			if ( ! $menu instanceof \WP_Term ) {
				continue;
			}
			$items[] = self::format_menu( $menu );
		}

		return array( 'menus' => $items );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function format_menu( \WP_Term $menu ): array {
		$locations = get_nav_menu_locations();
		$location  = array_search( (int) $menu->term_id, $locations, true );

		$menu_items = wp_get_nav_menu_items( (int) $menu->term_id ) ?: array();
		$formatted  = array();

		foreach ( $menu_items as $item ) {
			if ( ! $item instanceof \WP_Post ) {
				continue;
			}
			$formatted[] = array(
				'id'         => (int) $item->ID,
				'title'      => $item->title,
				'url'        => $item->url,
				'parent_id'  => (int) $item->menu_item_parent,
				'object'     => $item->object,
				'object_id'  => (int) $item->object_id,
				'menu_order' => (int) $item->menu_order,
			);
		}

		return array(
			'id'       => (int) $menu->term_id,
			'name'     => $menu->name,
			'slug'     => $menu->slug,
			'location' => false !== $location ? (string) $location : null,
			'items'    => $formatted,
		);
	}
}
