<?php
/**
 * Inventory: embedded forms.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Inventory;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\FormParser;

final class ListForms {

	public const NAME = 'zanini-site/list-forms';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Forms', 'zanini-site-abilities' ),
				'description'         => __( 'Inventory Spectra/UAG embedded forms on published pages.', 'zanini-site-abilities' ),
				'category'            => 'inventory',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => (object) array(),
				),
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
		$parser = new FormParser();
		$forms  = array();
		$pages  = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
			)
		);

		foreach ( $pages as $page ) {
			if ( $page instanceof \WP_Post ) {
				$forms = array_merge( $forms, $parser->parse_page_forms( $page ) );
			}
		}

		return array( 'forms' => $forms );
	}
}
