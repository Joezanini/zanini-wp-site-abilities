<?php
/**
 * Inventory: list published pages.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Inventory;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\PostHelper;

final class ListPages {

	public const NAME = 'zanini-site/list-pages';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Pages', 'zanini-site-abilities' ),
				'description'         => __( 'List published pages with metadata for audit inventory.', 'zanini-site-abilities' ),
				'category'            => 'inventory',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'include_content' => array(
							'type'        => 'boolean',
							'description' => 'Include raw post_content HTML.',
							'default'     => false,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'pages' => array( 'type' => 'array' ),
					),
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
		$input            = is_array( $input ) ? $input : array();
		$include_content  = ! empty( $input['include_content'] );
		$pages            = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$snapshots = array();

		foreach ( $pages as $page ) {
			if ( ! $page instanceof \WP_Post ) {
				continue;
			}

			$item = array(
				'id'                 => (int) $page->ID,
				'title'              => get_the_title( $page ),
				'slug'               => $page->post_name,
				'link'               => get_permalink( $page ),
				'modified_at'        => gmdate( 'c', strtotime( $page->post_modified_gmt . ' UTC' ) ),
				'is_stale'           => PostHelper::is_stale( $page->post_modified_gmt ),
				'embedded_media_ids' => PostHelper::extract_media_ids( $page->post_content ),
				'http_asset_count'   => PostHelper::count_http_assets( $page->post_content ),
			);

			if ( $include_content ) {
				$item['content_html'] = $page->post_content;
			}

			$snapshots[] = $item;
		}

		return array( 'pages' => $snapshots );
	}
}
