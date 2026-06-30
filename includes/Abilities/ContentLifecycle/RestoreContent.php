<?php
/**
 * Content lifecycle: restore page or post from trash.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\ContentLifecycle;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class RestoreContent {

	public const NAME = 'zanini-site/restore-content';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['type'] = array( 'type' => 'string', 'enum' => array( 'page', 'post' ) );
		$props['id']   = array( 'type' => 'integer' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Restore Content', 'zanini-site-abilities' ),
				'description'         => __( 'Restore a trashed page or post.', 'zanini-site-abilities' ),
				'category'            => 'content-lifecycle',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'type', 'id' ) ),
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
		$type  = (string) ( $input['type'] ?? '' );
		$cap   = 'page' === $type ? 'delete_pages' : 'delete_posts';
		$gate  = new AdminWriteGate();
		$check = $gate->validate( $input, $cap, self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || $post->post_type !== $type || 'trash' !== $post->post_status ) {
			return new \WP_Error( 'not_found', __( 'Trashed content not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			wp_untrash_post( (int) $post->ID );
		}

		$restored = get_post( (int) $post->ID );

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, $type, (int) $post->ID, 'trash', $restored ? $restored->post_status : 'restored', array(), true );
	}
}
