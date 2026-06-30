<?php
/**
 * Media library: trash attachment.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\MediaLibrary;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class TrashMedia {

	public const NAME = 'zanini-site/trash-media';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id'] = array( 'type' => 'integer' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Trash Media', 'zanini-site-abilities' ),
				'description'         => __( 'Move an attachment to trash.', 'zanini-site-abilities' ),
				'category'            => 'media-library',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'id' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'delete_posts' ),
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
		$check = $gate->validate( $input, 'delete_posts', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new \WP_Error( 'not_found', __( 'Attachment not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$dry_run = $gate->is_dry_run( $input );
		if ( ! $dry_run ) {
			wp_trash_post( (int) $post->ID );
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'attachment', (int) $post->ID, 'inherit', 'trash', array(), true );
	}
}
