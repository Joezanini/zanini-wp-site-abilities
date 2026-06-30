<?php
/**
 * Media library: upload attachment.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\MediaLibrary;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class UploadMedia {

	public const NAME = 'zanini-site/upload-media';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['file_url']    = array( 'type' => 'string' );
		$props['file_base64'] = array( 'type' => 'string' );
		$props['filename']    = array( 'type' => 'string' );
		$props['title']       = array( 'type' => 'string' );
		$props['alt_text']    = array( 'type' => 'string' );
		$props['caption']     = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Upload Media', 'zanini-site-abilities' ),
				'description'         => __( 'Upload a file to the media library.', 'zanini-site-abilities' ),
				'category'            => 'media-library',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'filename' ) ),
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

		$filename = (string) ( $input['filename'] ?? '' );
		if ( '' === $filename ) {
			return new \WP_Error( 'invalid_input', __( 'filename is required.', 'zanini-site-abilities' ), array( 'status' => 400 ) );
		}

		$dry_run = $gate->is_dry_run( $input );
		if ( $dry_run ) {
			return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'attachment', 0, 'new', 'dry_run', array(), true );
		}

		$bytes = self::load_file_bytes( $input );
		if ( is_wp_error( $bytes ) ) {
			return $bytes;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_upload_bits( $filename, null, $bytes );
		if ( ! empty( $upload['error'] ) ) {
			return new \WP_Error( 'upload_failed', (string) $upload['error'] );
		}

		$attachment = array(
			'post_mime_type' => wp_check_filetype( $filename )['type'] ?? 'application/octet-stream',
			'post_title'     => (string) ( $input['title'] ?? sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ) ),
			'post_content'   => '',
			'post_excerpt'   => (string) ( $input['caption'] ?? '' ),
			'post_status'    => 'inherit',
			'guid'           => $upload['url'],
		);

		$attachment_id = wp_insert_attachment( $attachment, $upload['file'] );
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		$metadata = wp_generate_attachment_metadata( (int) $attachment_id, $upload['file'] );
		wp_update_attachment_metadata( (int) $attachment_id, $metadata );

		if ( ! empty( $input['alt_text'] ) ) {
			update_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt_text'] ) );
		}

		$post = get_post( (int) $attachment_id );
		if ( ! $post ) {
			return new \WP_Error( 'upload_failed', __( 'Attachment creation failed.', 'zanini-site-abilities' ) );
		}

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'attachment', (int) $attachment_id, 'new', $upload['url'], array(), true ),
			array( 'media' => SearchMedia::format_item( $post ) )
		);
	}

	/**
	 * @param array<string, mixed> $input
	 * @return string|\WP_Error
	 */
	private static function load_file_bytes( array $input ) {
		if ( ! empty( $input['file_base64'] ) ) {
			$decoded = base64_decode( (string) $input['file_base64'], true );
			if ( false === $decoded ) {
				return new \WP_Error( 'invalid_input', __( 'file_base64 is not valid base64.', 'zanini-site-abilities' ), array( 'status' => 400 ) );
			}

			return $decoded;
		}

		if ( ! empty( $input['file_url'] ) ) {
			$response = wp_remote_get( (string) $input['file_url'] );
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			return (string) wp_remote_retrieve_body( $response );
		}

		return new \WP_Error( 'invalid_input', __( 'file_url or file_base64 is required.', 'zanini-site-abilities' ), array( 'status' => 400 ) );
	}
}
