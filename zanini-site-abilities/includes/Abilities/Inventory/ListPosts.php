<?php
/**
 * Inventory: list published posts.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Inventory;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\PostHelper;

final class ListPosts {

	public const NAME = 'zanini-site/list-posts';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Posts', 'zanini-site-abilities' ),
				'description'         => __( 'List published blog posts with featured image status.', 'zanini-site-abilities' ),
				'category'            => 'inventory',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'include_content' => array(
							'type'    => 'boolean',
							'default' => false,
						),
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
		$input           = is_array( $input ) ? $input : array();
		$include_content = ! empty( $input['include_content'] );
		$posts           = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$snapshots = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$featured = (int) get_post_thumbnail_id( $post );
			$item     = array(
				'id'                 => (int) $post->ID,
				'title'              => get_the_title( $post ),
				'slug'               => $post->post_name,
				'link'               => get_permalink( $post ),
				'modified_at'        => gmdate( 'c', strtotime( $post->post_modified_gmt . ' UTC' ) ),
				'featured_media_id'  => $featured,
				'has_featured_image' => $featured > 0,
			);

			if ( $include_content ) {
				$item['content_html'] = $post->post_content;
			}

			$snapshots[] = $item;
		}

		return array( 'posts' => $snapshots );
	}
}
