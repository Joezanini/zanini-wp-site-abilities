<?php
/**
 * Server-side image optimization on invoke.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class ImageOptimizer {

	public const DEFAULT_MAX_WIDTH = 2000;

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	public function optimize( int $media_id, int $max_width = self::DEFAULT_MAX_WIDTH, string $target_format = 'jpeg' ) {
		$file = get_attached_file( $media_id );
		if ( ! $file || ! file_exists( $file ) ) {
			return new \WP_Error( 'not_found', __( 'Media file not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return new \WP_Error( 'optimization_failed', $editor->get_error_message(), array( 'status' => 422 ) );
		}

		$size = $editor->get_size();
		if ( is_array( $size ) && ( $size['width'] ?? 0 ) > $max_width ) {
			$resized = $editor->resize( $max_width, null, false );
			if ( is_wp_error( $resized ) ) {
				return new \WP_Error( 'optimization_failed', $resized->get_error_message(), array( 'status' => 422 ) );
			}
		}

		$mime = 'image/jpeg';
		if ( 'webp' === $target_format && function_exists( 'imagewebp' ) ) {
			$mime = 'image/webp';
		}

		$upload_dir = wp_upload_dir();
		$basename   = pathinfo( $file, PATHINFO_FILENAME ) . '-optimized-' . $max_width;
		$extension  = 'webp' === $target_format && function_exists( 'imagewebp' ) ? 'webp' : 'jpg';
		$dest       = trailingslashit( $upload_dir['path'] ) . $basename . '.' . $extension;

		$saved = $editor->save( $dest, $mime );
		if ( is_wp_error( $saved ) ) {
			return new \WP_Error( 'optimization_failed', $saved->get_error_message(), array( 'status' => 422 ) );
		}

		$attachment = array(
			'post_mime_type' => $mime,
			'post_title'     => sanitize_file_name( $basename ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$new_id = wp_insert_attachment( $attachment, $dest );
		if ( ! $new_id || is_wp_error( $new_id ) ) {
			return new \WP_Error( 'optimization_failed', __( 'Failed to create optimized attachment.', 'zanini-site-abilities' ), array( 'status' => 422 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		$metadata = wp_generate_attachment_metadata( $new_id, $dest );
		wp_update_attachment_metadata( $new_id, $metadata );

		return array(
			'original_media_id'  => $media_id,
			'optimized_media_id' => (int) $new_id,
			'source_url'         => wp_get_attachment_url( $new_id ),
			'width'              => $saved['width'] ?? null,
			'height'             => $saved['height'] ?? null,
			'mime_type'          => $mime,
		);
	}
}
