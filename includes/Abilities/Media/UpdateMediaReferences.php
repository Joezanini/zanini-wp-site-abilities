<?php
/**
 * Media remediation: update in-content media references.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Media;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\ContentRemediator;
use ZaniniSiteAbilities\Services\PostHelper;
use ZaniniSiteAbilities\Services\WriteGate;

final class UpdateMediaReferences {

	public const NAME = 'zanini-site/update-media-references';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Media References', 'zanini-site-abilities' ),
				'description'         => __( 'Swap old media IDs/URLs for optimized variants in content.', 'zanini-site-abilities' ),
				'category'            => 'media',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id'   => array( 'type' => 'string' ),
						'batch_id'     => array( 'type' => 'string' ),
						'page_id'      => array( 'type' => 'integer' ),
						'post_id'      => array( 'type' => 'integer' ),
						'replacements' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
						'dry_run'      => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'replacements' ),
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

		$replacements = is_array( $input['replacements'] ?? null ) ? $input['replacements'] : array();
		$remediator   = new ContentRemediator();
		$result       = $remediator->replace_media_references( $post->post_content, $replacements );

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
			'original media references',
			count( $result['changes'] ) . ' reference(s) updated',
			$result['changes'],
			count( $result['changes'] ) > 0
		);
	}
}
