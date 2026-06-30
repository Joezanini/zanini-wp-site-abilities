<?php
/**
 * Shared content lifecycle helpers.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

final class ContentLifecycleHelper {

	/**
	 * @return array<string, mixed>
	 */
	public static function snapshot( \WP_Post $post, bool $include_revisions = false ): array {
		$item = array(
			'id'           => (int) $post->ID,
			'type'         => 'page' === $post->post_type ? 'page' : 'post',
			'title'        => get_the_title( $post ),
			'slug'         => $post->post_name,
			'status'       => $post->post_status,
			'content'      => $post->post_content,
			'excerpt'      => $post->post_excerpt,
			'modified_gmt' => gmdate( 'c', strtotime( $post->post_modified_gmt . ' UTC' ) ),
			'link'         => 'publish' === $post->post_status ? get_permalink( $post ) : null,
		);

		if ( 'post' === $post->post_type ) {
			$item['featured_media_id'] = (int) get_post_thumbnail_id( $post );
			$item['category_ids']      = array_map( 'intval', wp_get_post_categories( $post->ID ) );
			$item['tag_ids']           = array_map( 'intval', wp_get_post_tags( $post->ID, array( 'fields' => 'ids' ) ) ?: array() );
		}

		if ( $include_revisions ) {
			$revs = wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 10 ) );
			$item['revisions'] = array_map(
				static fn( \WP_Post $rev ): array => array(
					'id'           => (int) $rev->ID,
					'modified_gmt' => gmdate( 'c', strtotime( $rev->post_modified_gmt . ' UTC' ) ),
					'author_id'    => (int) $rev->post_author,
				),
				array_values( $revs )
			);
		}

		return $item;
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public static function build_post_args( array $input, string $post_type, ?int $post_id = null ): array {
		$args = array(
			'post_type'    => $post_type,
			'post_title'   => (string) ( $input['title'] ?? '' ),
			'post_content' => (string) ( $input['content'] ?? '' ),
			'post_excerpt' => (string) ( $input['excerpt'] ?? '' ),
			'post_status'  => (string) ( $input['status'] ?? 'draft' ),
		);

		if ( null !== $post_id ) {
			$args['ID'] = $post_id;
		}

		if ( ! empty( $input['slug'] ) ) {
			$args['post_name'] = sanitize_title( (string) $input['slug'] );
		}

		if ( 'future' === $args['post_status'] && ! empty( $input['scheduled_gmt'] ) ) {
			$args['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', strtotime( (string) $input['scheduled_gmt'] ) );
		}

		return $args;
	}
}
