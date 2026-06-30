<?php
/**
 * Detects concurrent edit conflicts on posts.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class ConflictDetector {

	public function check( \WP_Post $post, array $input ): true|\WP_Error {
		$expected = isset( $input['expected_modified_gmt'] ) ? (string) $input['expected_modified_gmt'] : '';
		if ( '' === $expected ) {
			return true;
		}

		$current = gmdate( 'c', strtotime( $post->post_modified_gmt . ' UTC' ) );
		$norm    = static fn( string $ts ): string => gmdate( 'Y-m-d H:i:s', strtotime( $ts ) );

		if ( $norm( $expected ) !== $norm( $current ) ) {
			return new \WP_Error(
				'conflict',
				__( 'Content changed since last read. Re-fetch and merge or omit expected_modified_gmt.', 'zanini-site-abilities' ),
				array(
					'status'                => 409,
					'expected_modified_gmt' => $expected,
					'current_modified_gmt'  => $current,
				)
			);
		}

		return true;
	}
}
