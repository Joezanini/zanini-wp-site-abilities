<?php
/**
 * Media library: update attachment metadata.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\MediaLibrary;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class UpdateMediaMeta {

	public const NAME = 'zanini-site/update-media-meta';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id']       = array( 'type' => 'integer' );
		$props['title']    = array( 'type' => 'string' );
		$props['alt_text'] = array( 'type' => 'string' );
		$props['caption']  = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Media Meta', 'zanini-site-abilities' ),
				'description'         => __( 'Update attachment title, alt text, or caption.', 'zanini-site-abilities' ),
				'category'            => 'media-library',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'id' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'upload_files' ),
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
		$check = $gate->validate( $input, 'upload_files', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post = get_post( (int) ( $input['id'] ?? 0 ) );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new \WP_Error( 'not_found', __( 'Attachment not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$before  = SearchMedia::format_item( $post );
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			$update = array( 'ID' => (int) $post->ID );
			if ( isset( $input['title'] ) ) {
				$update['post_title'] = (string) $input['title'];
			}
			if ( isset( $input['caption'] ) ) {
				$update['post_excerpt'] = (string) $input['caption'];
			}
			wp_update_post( $update );

			if ( isset( $input['alt_text'] ) ) {
				update_post_meta( (int) $post->ID, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt_text'] ) );
			}
			$post = get_post( (int) $post->ID );
		}

		if ( ! $post ) {
			return new \WP_Error( 'update_failed', __( 'Media update failed.', 'zanini-site-abilities' ) );
		}

		$after = SearchMedia::format_item( $post );

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'attachment', (int) $post->ID, $before['title'], $after['title'], array(), true ),
			array( 'media' => $after )
		);
	}
}
