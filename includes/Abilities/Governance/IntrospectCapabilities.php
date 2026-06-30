<?php
/**
 * Governance: introspect MCP capabilities.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Governance;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\Registry;
use ZaniniSiteAbilities\Services\CapabilityMatrixGenerator;

final class IntrospectCapabilities {

	public const NAME = 'zanini-site/introspect-capabilities';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Introspect Capabilities', 'zanini-site-abilities' ),
				'description'         => __( 'Return registered abilities and capability matrix summary.', 'zanini-site-abilities' ),
				'category'            => 'governance',
				'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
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
		$generator = new CapabilityMatrixGenerator();
		$verify    = $generator->verify();

		return array(
			'plugin_version' => defined( 'ZANINI_SITE_ABILITIES_VERSION' ) ? ZANINI_SITE_ABILITIES_VERSION : 'unknown',
			'ability_count'  => count( Registry::ability_names() ),
			'abilities'      => Registry::ability_names(),
			'matrix'         => $verify,
		);
	}
}
