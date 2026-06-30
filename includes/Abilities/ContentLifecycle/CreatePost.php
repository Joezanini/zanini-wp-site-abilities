<?php
/**
 * Content lifecycle: create post.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;
use ZaniniSiteAbilities\Services\BlockMarkupValidator;

final class CreatePost {

	public const NAME = 'zanini-site/create-post';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['title']   = array( 'type' => 'string' );
		$props['content'] = array( 'type' => 'string' );
		$props['excerpt'] = array( 'type' => 'string' );
		$props['slug']    = array( 'type' => 'string' );
		$props['status']  = array( 'type' => 'string' );
		$props['scheduled_gmt'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Create Post', 'zanini-site-abilities' ),
				'description'         => __( 'Create a post with serialized block markup.', 'zanini-site-abilities' ),
				'category'            => 'content-lifecycle',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => $props,
					'required'   => array( 'title', 'content' ),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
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
		$gate  = new AdminWriteGate();
		$check = $gate->validate( $input, 'edit_posts', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$content_check = ( new BlockMarkupValidator() )->validate( (string) ( $input['content'] ?? '' ) );
		if ( is_wp_error( $content_check ) ) {
			return $content_check;
		}

		$dry_run = $gate->is_dry_run( $input );
		$args    = ContentLifecycleHelper::build_post_args( $input, 'post' );

		if ( $dry_run ) {
			return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'post', 0, 'new', 'dry_run', array(), true );
		}

		$post_id = wp_insert_post( $args, true );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'create_failed', __( 'Post creation failed.', 'zanini-site-abilities' ) );
		}

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'post', (int) $post_id, 'new', $post->post_status, array( array( 'field' => 'created', 'value' => (string) $post_id ) ), true ),
			array( 'post' => ContentLifecycleHelper::snapshot( $post ) )
		);
	}
}
