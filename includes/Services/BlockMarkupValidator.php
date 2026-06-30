<?php
/**
 * Validates WordPress serialized block markup.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class BlockMarkupValidator {

	public function validate( string $content ): bool|\WP_Error {
		if ( '' === trim( $content ) ) {
			return true;
		}

		if ( str_contains( $content, '<!-- wp:' ) ) {
			return true;
		}

		if ( has_blocks( $content ) ) {
			return true;
		}

		if ( preg_match( '/^<!--\s*wp:freeform\s*-->[\s\S]*<!--\s*\/wp:freeform\s*-->$/', trim( $content ) ) ) {
			return true;
		}

		return new \WP_Error(
			'invalid_block_markup',
			__( 'Content must be WordPress serialized block markup (block HTML comments). Plain HTML fragments are rejected.', 'zanini-site-abilities' ),
			array( 'status' => 422 )
		);
	}
}
