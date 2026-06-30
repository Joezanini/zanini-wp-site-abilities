<?php
/**
 * Settings: get allowlisted options.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Settings;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\SettingsAllowlist;

final class GetSettings {

	public const NAME = 'zanini-site/get-settings';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Get Settings', 'zanini-site-abilities' ),
				'description'         => __( 'Read allowlisted site settings.', 'zanini-site-abilities' ),
				'category'            => 'settings',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'option_names' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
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
		$input   = is_array( $input ) ? $input : array();
		$names   = ! empty( $input['option_names'] ) ? (array) $input['option_names'] : array_keys( SettingsAllowlist::options() );
		$settings = array();

		foreach ( $names as $name ) {
			$key = (string) $name;
			if ( ! SettingsAllowlist::is_allowed( $key ) ) {
				continue;
			}
			$settings[] = array(
				'option_name' => $key,
				'value'       => get_option( $key ),
			);
		}

		return array( 'settings' => $settings );
	}
}
