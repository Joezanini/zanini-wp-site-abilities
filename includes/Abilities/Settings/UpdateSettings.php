<?php
/**
 * Settings: update allowlisted options.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Settings;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;
use ZaniniSiteAbilities\Services\SettingsAllowlist;

final class UpdateSettings {

	public const NAME = 'zanini-site/update-settings';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['settings'] = array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'option_name' => array( 'type' => 'string' ),
					'value'       => array(),
				),
				'required'   => array( 'option_name', 'value' ),
			),
		);

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Settings', 'zanini-site-abilities' ),
				'description'         => __( 'Update allowlisted site settings.', 'zanini-site-abilities' ),
				'category'            => 'settings',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'settings' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$gate     = new AdminWriteGate();
		$check    = $gate->validate( $input, 'manage_options', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$settings = (array) ( $input['settings'] ?? array() );
		$changes  = array();
		$warnings = array();

		foreach ( $settings as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$name = (string) ( $entry['option_name'] ?? '' );
			if ( ! SettingsAllowlist::is_allowed( $name ) ) {
				return new \WP_Error(
					'setting_out_of_scope',
					sprintf(
						/* translators: %s option name */
						__( 'Option %s is out of scope.', 'zanini-site-abilities' ),
						$name
					),
					array( 'status' => 403, 'option_name' => $name )
				);
			}
		}

		$dry_run = $gate->is_dry_run( $input );

		foreach ( $settings as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$name  = (string) $entry['option_name'];
			$before = get_option( $name );
			if ( ! $dry_run ) {
				update_option( $name, $entry['value'], false );
			}
			$changes[] = array(
				'option_name' => $name,
				'before'      => $before,
				'after'       => $entry['value'],
			);
			if ( 'permalink_structure' === $name ) {
				$warnings[] = __( 'Permalink changes may lag due to CDN or host caching.', 'zanini-site-abilities' );
			}
		}

		$result = AdminWriteAbilityHelper::finalize( self::NAME, $input, 'settings', 0, 'batch', 'updated', $changes, true );
		if ( $warnings ) {
			$result['warnings'] = array_merge( (array) ( $result['warnings'] ?? array() ), $warnings );
		}

		return $result;
	}
}
