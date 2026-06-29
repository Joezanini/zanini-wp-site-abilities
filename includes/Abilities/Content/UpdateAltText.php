<?php
/**
 * Content remediation: update image alt text.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Content;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\ContentRemediator;
use ZaniniSiteAbilities\Services\PostHelper;
use ZaniniSiteAbilities\Services\WriteGate;

final class UpdateAltText {

	public const NAME = 'zanini-site/update-alt-text';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Alt Text', 'zanini-site-abilities' ),
				'description'         => __( 'Set or update alt text on images in page or post content.', 'zanini-site-abilities' ),
				'category'            => 'content',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id' => array( 'type' => 'string' ),
						'batch_id'   => array( 'type' => 'string' ),
						'page_id'    => array( 'type' => 'integer' ),
						'post_id'    => array( 'type' => 'integer' ),
						'updates'    => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
						'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'updates' ),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ),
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
		$check = $gate->validate( $input, 'edit_pages' );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post_id = (int) ( $input['page_id'] ?? $input['post_id'] ?? 0 );
		$post    = PostHelper::get_post_for_edit( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'not_found', __( 'Published page or post not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$updates    = is_array( $input['updates'] ?? null ) ? $input['updates'] : array();
		$remediator = new ContentRemediator();
		$result     = $remediator->update_alt_text( $post->post_content, $updates );

		if ( ! $gate->is_dry_run( $input ) && $result['changes'] ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => $result['content'],
				)
			);
		}

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'page' === $post->post_type ? 'page' : 'post',
			$post_id,
			'alt updates pending',
			count( $result['changes'] ) . ' alt attribute(s) updated',
			$result['changes'],
			count( $result['changes'] ) > 0
		);
	}
}
