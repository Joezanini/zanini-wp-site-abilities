<?php
/**
 * Filter hook for MCP ability exposure (adapter + direct server).
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Mcp;

final class ExposureFilter {

	public const HOOK = 'zanini_site_mcp_exposure';

	/**
	 * Whether an ability should be exposed via MCP (default true).
	 *
	 * @param array<string, mixed> $args Ability registration args.
	 */
	public static function is_public( string $ability_name, array $args = array() ): bool {
		/**
		 * Filter MCP exposure for a registered ability.
		 *
		 * @param bool                 $is_public    Default true.
		 * @param string               $ability_name Full ability name.
		 * @param array<string, mixed> $args         Registration args.
		 */
		return (bool) apply_filters( self::HOOK, true, $ability_name, $args );
	}

	/**
	 * @param array<int, string>   $ability_names
	 * @param array<string, mixed> $args_by_name  Optional map of name => registration args.
	 * @return array<int, string>
	 */
	public static function filter_names( array $ability_names, array $args_by_name = array() ): array {
		$filtered = array();

		foreach ( $ability_names as $name ) {
			$args = $args_by_name[ $name ] ?? array();
			if ( self::is_public( $name, $args ) ) {
				$filtered[] = $name;
			}
		}

		return $filtered;
	}
}
