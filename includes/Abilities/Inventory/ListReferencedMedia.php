<?php
/**
 * Inventory: referenced media metadata.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Inventory;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\PostHelper;

final class ListReferencedMedia {

	public const NAME = 'zanini-site/list-referenced-media';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Referenced Media', 'zanini-site-abilities' ),
				'description'         => __( 'Retrieve metadata for media referenced by published pages and posts.', 'zanini-site-abilities' ),
				'category'            => 'inventory',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'page_id' => array( 'type' => 'integer' ),
						'post_id' => array( 'type' => 'integer' ),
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
		$input      = is_array( $input ) ? $input : array();
		$media_map  = array();
		$posts      = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
			)
		);

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			if ( ! empty( $input['page_id'] ) && 'page' === $post->post_type && (int) $post->ID !== (int) $input['page_id'] ) {
				continue;
			}

			if ( ! empty( $input['post_id'] ) && 'post' === $post->post_type && (int) $post->ID !== (int) $input['post_id'] ) {
				continue;
			}

			$ids = PostHelper::extract_media_ids( $post->post_content );
			$thumb = (int) get_post_thumbnail_id( $post );
			if ( $thumb > 0 ) {
				$ids[] = $thumb;
			}

			foreach ( array_unique( $ids ) as $media_id ) {
				if ( ! isset( $media_map[ $media_id ] ) ) {
					$media_map[ $media_id ] = array(
						'referenced_by' => array(),
					);
				}
				$media_map[ $media_id ]['referenced_by'][] = (int) $post->ID;
			}
		}

		$media = array();
		foreach ( $media_map as $media_id => $meta ) {
			$attachment = get_post( (int) $media_id );
			if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
				continue;
			}

			$data   = wp_get_attachment_metadata( (int) $media_id );
			$width  = is_array( $data ) ? (int) ( $data['width'] ?? 0 ) : 0;
			$height = is_array( $data ) ? (int) ( $data['height'] ?? 0 ) : 0;

			$media[] = array(
				'id'            => (int) $media_id,
				'title'         => get_the_title( $attachment ),
				'source_url'    => wp_get_attachment_url( (int) $media_id ),
				'mime_type'     => get_post_mime_type( $attachment ),
				'width'         => $width,
				'height'        => $height,
				'alt_text'      => (string) get_post_meta( (int) $media_id, '_wp_attachment_image_alt', true ),
				'referenced_by' => array_values( array_unique( $meta['referenced_by'] ) ),
				'is_oversized'  => $width > 2000,
			);
		}

		return array( 'media' => $media );
	}
}
