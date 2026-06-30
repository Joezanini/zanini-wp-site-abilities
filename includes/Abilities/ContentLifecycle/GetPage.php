<?php
/**
 * Content lifecycle: get page by ID.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class GetPage {

	public const NAME = 'zanini-site/get-page';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Get Page', 'zanini-site-abilities' ),
				'description'         => __( 'Get a page snapshot including block markup.', 'zanini-site-abilities' ),
				'category'            => 'content-lifecycle',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'id'                 => array( 'type' => 'integer' ),
						'include_revisions'  => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'id' ),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => array( AbilityRegistrar::class, 'can_read' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute( $input ) {
		$input = is_array( $input ) ? $input : array();
		$post  = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || 'page' !== $post->post_type ) {
			return new \WP_Error( 'not_found', __( 'Page not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		return array(
			'page' => ContentLifecycleHelper::snapshot( $post, ! empty( $input['include_revisions'] ) ),
		);
	}
}
