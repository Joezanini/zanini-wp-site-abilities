<?php
/**
 * Jetpack Forms proxy ability registration.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Mcp;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class ProxyRegistry {

	/**
	 * @return array<string, string>
	 */
	public static function proxy_map(): array {
		return array(
			'zanini-site/jetpack-list-forms'            => 'jetpack-forms/list-forms',
			'zanini-site/jetpack-get-form'              => 'jetpack-forms/get-form',
			'zanini-site/jetpack-create-form'           => 'jetpack-forms/create-form',
			'zanini-site/jetpack-delete-form'           => 'jetpack-forms/delete-form',
			'zanini-site/jetpack-get-responses'         => 'jetpack-forms/get-responses',
			'zanini-site/jetpack-update-response'       => 'jetpack-forms/update-response',
			'zanini-site/jetpack-bulk-update-responses' => 'jetpack-forms/bulk-update-responses',
			'zanini-site/jetpack-get-status-counts'     => 'jetpack-forms/get-status-counts',
		);
	}

	/**
	 * @return array<int, string>
	 */
	public static function proxy_names(): array {
		return array_keys( self::proxy_map() );
	}

	public static function register_hooks(): void {
		add_action( 'wp_abilities_api_init', array( self::class, 'register_proxies' ), 20 );
	}

	public static function register_proxies(): void {
		foreach ( self::proxy_map() as $proxy_name => $source_ability ) {
			self::register_proxy( $proxy_name, $source_ability );
		}
	}

	private static function register_proxy( string $proxy_name, string $source_ability ): void {
		$tool_suffix = str_replace( 'zanini-site/', '', $proxy_name );

		AbilityRegistrar::register(
			$proxy_name,
			array(
				'label'               => sprintf(
					/* translators: %s proxy tool suffix */
					__( 'Jetpack Proxy: %s', 'zanini-site-abilities' ),
					$tool_suffix
				),
				'description'         => sprintf(
					/* translators: %s source ability */
					__( 'Delegates to %s', 'zanini-site-abilities' ),
					$source_ability
				),
				'category'            => 'forms-proxy',
				'input_schema'        => array( 'type' => 'object' ),
				'execute_callback'    => static function ( $input ) use ( $source_ability ) {
					if ( ! function_exists( 'wp_execute_ability' ) ) {
						return new \WP_Error( 'abilities_unavailable', __( 'Abilities API unavailable.', 'zanini-site-abilities' ) );
					}

					return wp_execute_ability( $source_ability, is_array( $input ) ? $input : array() );
				},
				'permission_callback' => array( AbilityRegistrar::class, 'can_read' ),
				'meta'                => array(
					'show_in_rest'    => true,
					'proxy_source'    => $source_ability,
					'is_jetpack_proxy' => true,
				),
			)
		);
	}
}
