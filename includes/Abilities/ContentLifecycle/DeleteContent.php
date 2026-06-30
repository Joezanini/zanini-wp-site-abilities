<?php
/**
 * Content lifecycle: permanently delete page or post.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class DeleteContent {

	public const NAME = 'zanini-site/delete-content';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['type'] = array( 'type' => 'string', 'enum' => array( 'page', 'post' ) );
		$props['id']   = array( 'type' => 'integer' );
		$props['confirm_permanent_delete'] = array( 'type' => 'boolean' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Delete Content', 'zanini-site-abilities' ),
				'description'         => __( 'Permanently delete a page or post.', 'zanini-site-abilities' ),
				'category'            => 'content-lifecycle',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'type', 'id', 'confirm_permanent_delete' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'delete_pages' ) || current_user_can( 'delete_posts' ),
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
		if ( empty( $input['confirm_permanent_delete'] ) ) {
			return new \WP_Error( 'confirmation_required', __( 'confirm_permanent_delete must be true.', 'zanini-site-abilities' ), array( 'status' => 400 ) );
		}

		$type = (string) ( $input['type'] ?? '' );
		$cap  = 'page' === $type ? 'delete_pages' : 'delete_posts';
		$gate = new AdminWriteGate();
		$check = $gate->validate( $input, $cap, self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || $post->post_type !== $type ) {
			return new \WP_Error( 'not_found', __( 'Content not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$post_id = (int) $post->ID;
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			wp_delete_post( $post_id, true );
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, $type, $post_id, (string) $post_id, 'deleted', array(), true );
	}
}
