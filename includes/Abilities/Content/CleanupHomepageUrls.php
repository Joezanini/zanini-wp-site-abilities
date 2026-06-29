<?php
/**
 * Content remediation: cleanup homepage raw URL display.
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

final class CleanupHomepageUrls {

	public const NAME = 'zanini-site/cleanup-homepage-urls';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Cleanup Homepage URLs', 'zanini-site-abilities' ),
				'description'         => __( 'Remove raw URL display artifacts from homepage blog listing.', 'zanini-site-abilities' ),
				'category'            => 'content',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id' => array( 'type' => 'string' ),
						'batch_id'   => array( 'type' => 'string' ),
						'page_id'    => array( 'type' => 'integer', 'default' => 9 ),
						'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
					),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_pages' ),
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

		$post_id = (int) ( $input['page_id'] ?? 9 );
		$post    = PostHelper::get_post_for_edit( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'not_found', __( 'Published page not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$remediator = new ContentRemediator();
		$result     = $remediator->cleanup_homepage_urls( $post->post_content );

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
			'page',
			$post_id,
			'homepage listing with raw URLs',
			'raw URL list items cleaned',
			$result['changes'],
			count( $result['changes'] ) > 0
		);
	}
}
