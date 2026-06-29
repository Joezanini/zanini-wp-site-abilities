<?php
/**
 * Media remediation: convert PNG to modern format.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Media;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\ImageOptimizer;
use ZaniniSiteAbilities\Services\WriteGate;

final class ConvertImageFormat {

	public const NAME = 'zanini-site/convert-image-format';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Convert Image Format', 'zanini-site-abilities' ),
				'description'         => __( 'Convert referenced PNG assets to WebP or JPEG.', 'zanini-site-abilities' ),
				'category'            => 'media',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id'     => array( 'type' => 'string' ),
						'batch_id'       => array( 'type' => 'string' ),
						'media_id'       => array( 'type' => 'integer' ),
						'target_format'  => array( 'type' => 'string', 'enum' => array( 'webp', 'jpeg' ), 'default' => 'webp' ),
						'delete_original'=> array( 'type' => 'boolean', 'default' => false ),
						'dry_run'        => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'media_id' ),
				),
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
		$input  = is_array( $input ) ? $input : array();
		$gate   = new WriteGate();
		$check  = $gate->validate( $input, 'upload_files' );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$media_id      = (int) ( $input['media_id'] ?? 0 );
		$target_format = (string) ( $input['target_format'] ?? 'webp' );
		$mime          = get_post_mime_type( $media_id );

		if ( $gate->is_dry_run( $input ) ) {
			return WriteGate::remediation_result(
				array(
					'success' => true,
					'dry_run' => true,
					'changes' => array(
						array(
							'field'  => 'media.mime',
							'before' => (string) $mime,
							'after'  => "would convert to {$target_format}",
						),
					),
				)
			);
		}

		$optimizer = new ImageOptimizer();
		$result    = $optimizer->optimize( $media_id, ImageOptimizer::DEFAULT_MAX_WIDTH, $target_format );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $input['delete_original'] ) ) {
			wp_delete_attachment( $media_id, true );
		}

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'media',
			$media_id,
			(string) $mime,
			(string) ( $result['mime_type'] ?? $target_format ),
			array(
				array(
					'field'  => 'media.converted',
					'before' => (string) wp_get_attachment_url( $media_id ),
					'after'  => (string) ( $result['source_url'] ?? '' ),
				),
			),
			true
		);
	}
}
