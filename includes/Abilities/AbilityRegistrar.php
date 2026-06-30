<?php
/**
 * Ability registration helper.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

use ZaniniSiteAbilities\Support\McpMeta;

final class AbilityRegistrar {

	/**
	 * @param array<string, mixed> $args
	 */
	public static function register( string $name, array $args ): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$meta = isset( $args['meta'] ) && is_array( $args['meta'] ) ? $args['meta'] : array();
		$args['meta'] = McpMeta::merge_into( $name, $meta, $args );

		wp_register_ability( $name, $args );
	}

	public static function can_read(): bool {
		return current_user_can( 'read' );
	}
}
