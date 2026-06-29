<?php
/**
 * Content remediation: fix page/post title formatting.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Content;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Abilities\WriteAbilityHelper;
use ZaniniSiteAbilities\Services\PostHelper;
use ZaniniSiteAbilities\Services\WriteGate;

final class FixPageTitle {

	public const NAME = 'zanini-site/fix-page-title';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Fix Page Title', 'zanini-site-abilities' ),
				'description'         => __( 'Update page or post title without modifying body content.', 'zanini-site-abilities' ),
				'category'            => 'content',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id' => array( 'type' => 'string' ),
						'batch_id'   => array( 'type' => 'string' ),
						'page_id'    => array( 'type' => 'integer' ),
						'post_id'    => array( 'type' => 'integer' ),
						'title'      => array( 'type' => 'string' ),
						'dry_run'    => array( 'type' => 'boolean', 'default' => false ),
					),
					'required'   => array( 'title' ),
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

		$new_title   = sanitize_text_field( (string) ( $input['title'] ?? '' ) );
		$old_title   = get_the_title( $post );
		$changes     = array(
			array(
				'field'  => 'title',
				'before' => $old_title,
				'after'  => $new_title,
			),
		);

		if ( ! $gate->is_dry_run( $input ) ) {
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => $new_title,
				)
			);
		}

		return WriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'page' === $post->post_type ? 'page' : 'post',
			$post_id,
			$old_title,
			$new_title,
			$changes,
			$old_title !== $new_title
		);
	}
}
