<?php
/**
 * MCP exposure metadata for Abilities API registrations.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Support;

use ZaniniSiteAbilities\Mcp\ExposureFilter;

final class McpMeta {

	/**
	 * Default MCP adapter metadata for a registered ability.
	 *
	 * @param array<string, mixed> $args Ability registration args (for filter context).
	 * @return array<string, mixed>
	 */
	public static function defaults( string $ability_name, array $args = array() ): array {
		$is_public = ExposureFilter::is_public( $ability_name, $args );

		return array(
			'mcp' => array(
				'public' => $is_public,
				'type'   => 'tool',
			),
		);
	}

	/**
	 * Merge MCP meta into existing ability meta without clobbering other keys.
	 *
	 * @param array<string, mixed> $meta
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>
	 */
	public static function merge_into( string $ability_name, array $meta, array $args = array() ): array {
		$mcp_defaults = self::defaults( $ability_name, $args );

		if ( isset( $meta['mcp'] ) && is_array( $meta['mcp'] ) ) {
			$meta['mcp'] = array_merge( $mcp_defaults['mcp'], $meta['mcp'] );
		} else {
			$meta['mcp'] = $mcp_defaults['mcp'];
		}

		return $meta;
	}
}
