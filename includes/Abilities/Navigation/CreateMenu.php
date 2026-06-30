<?php
/**
 * Navigation: create menu.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Navigation;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class CreateMenu {

	public const NAME = 'zanini-site/create-menu';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['name'] = array( 'type' => 'string' );
		$props['slug'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Create Menu', 'zanini-site-abilities' ),
				'description'         => __( 'Create a navigation menu.', 'zanini-site-abilities' ),
				'category'            => 'navigation',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'name' ) ),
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

		$dry_run = $gate->is_dry_run( $input );
		if ( $dry_run ) {
			return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'menu', 0, 'new', 'dry_run', array(), true );
		}

		$result = wp_create_nav_menu( (string) ( $input['name'] ?? '' ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$menu = get_term( (int) $result, 'nav_menu' );
		if ( ! $menu instanceof \WP_Term ) {
			return new \WP_Error( 'create_failed', __( 'Menu creation failed.', 'zanini-site-abilities' ) );
		}

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'menu', (int) $menu->term_id, 'new', $menu->slug, array(), true ),
			array( 'menu' => ListMenus::format_menu( $menu ) )
		);
	}
}
