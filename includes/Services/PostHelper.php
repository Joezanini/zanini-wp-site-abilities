<?php
/**
 * Shared inventory and content helpers.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class PostHelper {

	public static function get_post_for_edit( int $post_id ): ?\WP_Post {
		$post = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) ) {
			return null;
		}

		if ( 'publish' !== $post->post_status ) {
			return null;
		}

		return $post;
	}

	/**
	 * @return array<int>
	 */
	public static function extract_media_ids( string $content ): array {
		$ids = array();
		if ( preg_match_all( '/wp-image-(\d+)/', $content, $matches ) ) {
			foreach ( $matches[1] as $id ) {
				$ids[] = (int) $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	public static function count_http_assets( string $content ): int {
		preg_match_all( '#\bhttp://[^\s"\'<>]+#i', $content, $matches );

		return count( $matches[0] ?? array() );
	}

	public static function is_stale( string $modified_gmt ): bool {
		$modified = strtotime( $modified_gmt );
		if ( false === $modified ) {
			return false;
		}

		$year_ago = strtotime( '-12 months' );

		return $modified < $year_ago;
	}
}
