<?php
/**
 * Ability registration helper.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

final class AbilityRegistrar {

	/**
	 * @param array<string, mixed> $args
	 */
	public static function register( string $name, array $args ): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability( $name, $args );
	}

	public static function can_read(): bool {
		return current_user_can( 'read' );
	}
}
