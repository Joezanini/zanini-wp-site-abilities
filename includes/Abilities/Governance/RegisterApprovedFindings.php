<?php
/**
 * Governance: register approved findings.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Governance;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\ApprovalRegistry;

final class RegisterApprovedFindings {

	public const NAME = 'zanini-site/register-approved-findings';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Register Approved Findings', 'zanini-site-abilities' ),
				'description'         => __( 'Register audit finding IDs or batch IDs approved for remediation.', 'zanini-site-abilities' ),
				'category'            => 'governance',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'references' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'object' ),
						),
					),
					'required'   => array( 'references' ),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function execute( $input ): array {
		$input      = is_array( $input ) ? $input : array();
		$references = $input['references'] ?? array();
		$registry   = new ApprovalRegistry();
		$registered = array();
		$skipped    = array();

		if ( ! is_array( $references ) ) {
			return array( 'registered' => array(), 'skipped' => array( 'invalid_references' ) );
		}

		foreach ( $references as $reference ) {
			if ( ! is_array( $reference ) ) {
				$skipped[] = 'invalid';
				continue;
			}

			$id = (string) ( $reference['reference_id'] ?? '' );
			if ( $registry->register( $reference ) ) {
				$registered[] = $id;
			} else {
				$skipped[] = $id ?: 'invalid';
			}
		}

		return array(
			'registered' => $registered,
			'skipped'    => $skipped,
		);
	}
}
