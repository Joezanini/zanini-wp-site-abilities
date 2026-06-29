<?php
/**
 * Content remediation: fix mixed HTTP/HTTPS asset URLs.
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

final class FixMixedContent {

	public const NAME = 'zanini-site/fix-mixed-content';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Fix Mixed Content', 'zanini-site-abilities' ),
				'description'         => __( 'Replace HTTP asset URLs with HTTPS in page or post content.', 'zanini-site-abilities' ),
				'category'            => 'content',
				'input_schema'        => self::input_schema(),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function input_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'finding_id' => array( 'type' => 'string' ),
				'batch_id'   => array( 'type' => 'string' ),
				'page_id'    => array( 'type' => 'integer' ),
				'post_id'    => array( 'type' => 'integer' ),
				'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
			),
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

		$before_count = PostHelper::count_http_assets( $post->post_content );
		$remediator   = new ContentRemediator();
		$result       = $remediator->fix_mixed_content( $post->post_content );
		$after_count  = PostHelper::count_http_assets( $result['content'] );

		if ( ! $gate->is_dry_run( $input ) ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => $result['content'],
				)
			);
		}

		$resource_type = 'page' === $post->post_type ? 'page' : 'post';

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			$resource_type,
			$post_id,
			"http_asset_count={$before_count}",
			"http_asset_count={$after_count}",
			$result['changes'],
			$after_count < $before_count
		);
	}
}
