<?php
/**
 * Media remediation: assign featured image to post.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Media;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\WriteGate;

final class AssignFeaturedImage {

	public const NAME = 'zanini-site/assign-featured-image';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Assign Featured Image', 'zanini-site-abilities' ),
				'description'         => __( 'Set featured image on a blog post.', 'zanini-site-abilities' ),
				'category'            => 'media',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id' => array( 'type' => 'string' ),
						'batch_id'   => array( 'type' => 'string' ),
						'post_id'    => array( 'type' => 'integer' ),
						'media_id'   => array( 'type' => 'integer' ),
						'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'post_id', 'media_id' ),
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
		$gate  = new WriteGate();
		$check = $gate->validate( $input, 'edit_posts' );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post_id  = (int) ( $input['post_id'] ?? 0 );
		$media_id = (int) ( $input['media_id'] ?? 0 );
		$post     = get_post( $post_id );

		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new \WP_Error( 'not_found', __( 'Published post not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$before = (int) get_post_thumbnail_id( $post_id );

		if ( ! $gate->is_dry_run( $input ) ) {
			set_post_thumbnail( $post_id, $media_id );
		}

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'post',
			$post_id,
			"featured_media_id={$before}",
			"featured_media_id={$media_id}",
			array(
				array(
					'field'  => 'featured_media_id',
					'before' => (string) $before,
					'after'  => (string) $media_id,
				),
			),
			$before !== $media_id
		);
	}
}
