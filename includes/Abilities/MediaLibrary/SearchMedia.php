<?php
/**
 * Media library: search attachments.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\MediaLibrary;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class SearchMedia {

	public const NAME = 'zanini-site/search-media';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Search Media', 'zanini-site-abilities' ),
				'description'         => __( 'Search the media library.', 'zanini-site-abilities' ),
				'category'            => 'media-library',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'search'    => array( 'type' => 'string' ),
						'mime_type' => array( 'type' => 'string' ),
						'after'     => array( 'type' => 'string' ),
						'before'    => array( 'type' => 'string' ),
						'page'      => array( 'type' => 'integer', 'default' => 1 ),
						'per_page'  => array( 'type' => 'integer', 'default' => 20 ),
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
		$input    = is_array( $input ) ? $input : array();
		$page     = max( 1, (int) ( $input['page'] ?? 1 ) );
		$per_page = min( 100, max( 1, (int) ( $input['per_page'] ?? 20 ) ) );

		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $input['search'] ) ) {
			$args['s'] = (string) $input['search'];
		}

		if ( ! empty( $input['mime_type'] ) ) {
			$args['post_mime_type'] = (string) $input['mime_type'];
		}

		$date_query = array();
		if ( ! empty( $input['after'] ) ) {
			$date_query['after'] = (string) $input['after'];
		}
		if ( ! empty( $input['before'] ) ) {
			$date_query['before'] = (string) $input['before'];
		}
		if ( $date_query ) {
			$args['date_query'] = array( $date_query );
		}

		$query = new \WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $attachment ) {
			if ( ! $attachment instanceof \WP_Post ) {
				continue;
			}
			$items[] = self::format_item( $attachment );
		}

		return array(
			'media' => $items,
			'total' => (int) $query->found_posts,
			'page'  => $page,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function format_item( \WP_Post $attachment ): array {
		$meta = wp_get_attachment_metadata( (int) $attachment->ID );

		return array(
			'id'          => (int) $attachment->ID,
			'title'       => get_the_title( $attachment ),
			'source_url'  => wp_get_attachment_url( (int) $attachment->ID ),
			'mime_type'   => $attachment->post_mime_type,
			'width'       => isset( $meta['width'] ) ? (int) $meta['width'] : null,
			'height'      => isset( $meta['height'] ) ? (int) $meta['height'] : null,
			'alt_text'    => (string) get_post_meta( (int) $attachment->ID, '_wp_attachment_image_alt', true ),
			'caption'     => $attachment->post_excerpt,
			'uploaded_at' => gmdate( 'c', strtotime( $attachment->post_date_gmt . ' UTC' ) ),
		);
	}
}
