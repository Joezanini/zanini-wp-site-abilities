<?php
/**
 * Governance: register operation token.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Governance;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\ApprovalRegistry;

final class RegisterOperationToken {

	public const NAME = 'zanini-site/register-operation-token';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Register Operation Token', 'zanini-site-abilities' ),
				'description'         => __( 'Issue a single-use operation token for admin writes.', 'zanini-site-abilities' ),
				'category'            => 'governance',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'scope'             => array( 'type' => 'string' ),
						'expires_in_hours'  => array( 'type' => 'integer', 'default' => 24 ),
						'allowed_abilities' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
						'note'              => array( 'type' => 'string' ),
					),
					'required'   => array( 'scope' ),
				),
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
		$input  = is_array( $input ) ? $input : array();
		$result = ( new ApprovalRegistry() )->issue_operation_token( $input );

		if ( false === $result ) {
			return new \WP_Error( 'token_issue_failed', __( 'Failed to issue operation token.', 'zanini-site-abilities' ) );
		}

		return $result;
	}
}
