<?php
/**
 * Content lifecycle: update post.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;
use ZaniniSiteAbilities\Services\BlockMarkupValidator;
use ZaniniSiteAbilities\Services\ConflictDetector;

final class UpdatePost {

	public const NAME = 'zanini-site/update-post';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id'] = array( 'type' => 'integer' );
		$props['title'] = array( 'type' => 'string' );
		$props['content'] = array( 'type' => 'string' );
		$props['excerpt'] = array( 'type' => 'string' );
		$props['slug'] = array( 'type' => 'string' );
		$props['status'] = array( 'type' => 'string' );
		$props['scheduled_gmt'] = array( 'type' => 'string' );
		$props['expected_modified_gmt'] = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Post', 'zanini-site-abilities' ),
				'description'         => __( 'Update a post with conflict detection.', 'zanini-site-abilities' ),
				'category'            => 'content-lifecycle',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'id' ) ),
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

		$post = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || 'post' !== $post->post_type ) {
			return new \WP_Error( 'not_found', __( 'Post not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$conflict = ( new ConflictDetector() )->check( $post, $input );
		if ( is_wp_error( $conflict ) ) {
			return $conflict;
		}

		if ( isset( $input['content'] ) ) {
			$content_check = ( new BlockMarkupValidator() )->validate( (string) $input['content'] );
			if ( is_wp_error( $content_check ) ) {
				return $content_check;
			}
		}

		$before  = ContentLifecycleHelper::snapshot( $post );
		$dry_run = $gate->is_dry_run( $input );
		$args    = ContentLifecycleHelper::build_post_args( $input, 'post', (int) $post->ID );

		if ( ! $dry_run ) {
			$result = wp_update_post( $args, true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$post = get_post( (int) $post->ID );
		}

		if ( ! $post ) {
			return new \WP_Error( 'update_failed', __( 'Post update failed.', 'zanini-site-abilities' ) );
		}

		$after = ContentLifecycleHelper::snapshot( $post );

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'post', (int) $post->ID, $before['modified_gmt'], $after['modified_gmt'], array(), true ),
			array( 'post' => $after )
		);
	}
}
