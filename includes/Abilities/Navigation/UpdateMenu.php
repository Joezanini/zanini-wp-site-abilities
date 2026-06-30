<?php
/**
 * Navigation: update menu.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Navigation;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class UpdateMenu {

	public const NAME = 'zanini-site/update-menu';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id']   = array( 'type' => 'integer' );
		$props['name'] = array( 'type' => 'string' );
		$props['slug'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Menu', 'zanini-site-abilities' ),
				'description'         => __( 'Update a navigation menu name or slug.', 'zanini-site-abilities' ),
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

		$before  = ListMenus::format_menu( $menu );
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			$args = array();
			if ( isset( $input['name'] ) ) {
				$args['name'] = (string) $input['name'];
			}
			if ( isset( $input['slug'] ) ) {
				$args['slug'] = (string) $input['slug'];
			}
			$result = wp_update_term( (int) $menu->term_id, 'nav_menu', $args );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$menu = get_term( (int) $menu->term_id, 'nav_menu' );
		}

		if ( ! $menu instanceof \WP_Term ) {
			return new \WP_Error( 'update_failed', __( 'Menu update failed.', 'zanini-site-abilities' ) );
		}

		$after = ListMenus::format_menu( $menu );

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'menu', (int) $menu->term_id, $before['slug'], $after['slug'], array(), true ),
			array( 'menu' => $after )
		);
	}
}
