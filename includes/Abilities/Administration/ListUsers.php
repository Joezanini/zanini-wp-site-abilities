<?php
/**
 * Administration v2.1: list users.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Administration;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class ListUsers {

	public const NAME = 'zanini-site/list-users';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Users', 'zanini-site-abilities' ),
				'description'         => __( 'List site users.', 'zanini-site-abilities' ),
				'category'            => 'administration',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'search'   => array( 'type' => 'string' ),
						'role'     => array( 'type' => 'string' ),
						'per_page' => array( 'type' => 'integer', 'default' => 20 ),
					),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'list_users' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function execute( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$args  = array(
			'number' => min( 100, max( 1, (int) ( $input['per_page'] ?? 20 ) ) ),
		);

		if ( ! empty( $input['search'] ) ) {
			$args['search'] = '*' . (string) $input['search'] . '*';
		}
		if ( ! empty( $input['role'] ) ) {
			$args['role'] = (string) $input['role'];
		}

		$query = new \WP_User_Query( $args );
		$users = array();

		foreach ( $query->get_results() as $user ) {
			if ( ! $user instanceof \WP_User ) {
				continue;
			}
			$users[] = array(
				'id'           => (int) $user->ID,
				'login'        => $user->user_login,
				'email'        => $user->user_email,
				'display_name' => $user->display_name,
				'roles'        => $user->roles,
			);
		}

		return array( 'users' => $users );
	}
}
