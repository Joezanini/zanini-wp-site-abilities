<?php
/**
 * Media remediation: optimize oversized image on invoke.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Media;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\ImageOptimizer;
use ZaniniSiteAbilities\Services\WriteGate;

final class OptimizeImage {

	public const NAME = 'zanini-site/optimize-image';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Optimize Image', 'zanini-site-abilities' ),
				'description'         => __( 'Resize and compress oversized media server-side.', 'zanini-site-abilities' ),
				'category'            => 'media',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id' => array( 'type' => 'string' ),
						'batch_id'   => array( 'type' => 'string' ),
						'media_id'   => array( 'type' => 'integer' ),
						'max_width'  => array( 'type' => 'integer', 'default' => 2000 ),
						'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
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
		$input = is_array( $input ) ? $input : array();
		$gate  = new WriteGate();
		$check = $gate->validate( $input, 'upload_files' );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$media_id  = (int) ( $input['media_id'] ?? 0 );
		$max_width = (int) ( $input['max_width'] ?? ImageOptimizer::DEFAULT_MAX_WIDTH );

		if ( $gate->is_dry_run( $input ) ) {
			$url = wp_get_attachment_url( $media_id );
			return WriteGate::remediation_result(
				array(
					'success' => true,
					'dry_run' => true,
					'changes' => array(
						array(
							'field'  => 'media.optimize',
							'before' => (string) $url,
							'after'  => "would optimize to max_width={$max_width}",
						),
					),
				)
			);
		}

		$optimizer = new ImageOptimizer();
		$result    = $optimizer->optimize( $media_id, $max_width );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'media',
			$media_id,
			"original media_id={$media_id}",
			'optimized media_id=' . ( $result['optimized_media_id'] ?? '' ),
			array(
				array(
					'field'  => 'media.url',
					'before' => (string) wp_get_attachment_url( $media_id ),
					'after'  => (string) ( $result['source_url'] ?? '' ),
				),
			),
			true
		);
	}
}
