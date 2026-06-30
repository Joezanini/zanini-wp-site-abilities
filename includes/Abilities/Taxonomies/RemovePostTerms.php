<?php
/**
 * Taxonomies: remove terms from post.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Taxonomies;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class RemovePostTerms {

	public const NAME = 'zanini-site/remove-post-terms';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['post_id']  = array( 'type' => 'integer' );
		$props['taxonomy'] = array( 'type' => 'string', 'enum' => array( 'category', 'post_tag' ) );
		$props['term_ids'] = array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Remove Post Terms', 'zanini-site-abilities' ),
				'description'         => __( 'Remove categories or tags from a post.', 'zanini-site-abilities' ),
				'category'            => 'taxonomies',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'post_id', 'taxonomy', 'term_ids' ) ),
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
		$gate  = new AdminWriteGate();
		$check = $gate->validate( $input, 'edit_posts', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$post = get_post( (int) ( $input['post_id'] ?? 0 ) );
		if ( ! $post || 'post' !== $post->post_type ) {
			return new \WP_Error( 'not_found', __( 'Post not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$taxonomy  = (string) ( $input['taxonomy'] ?? '' );
		$remove    = array_map( 'intval', (array) ( $input['term_ids'] ?? array() ) );
		$current   = wp_get_object_terms( (int) $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		$before    = is_array( $current ) ? $current : array();
		$remaining = array_values( array_diff( $before, $remove ) );
		$dry_run   = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			wp_set_object_terms( (int) $post->ID, $remaining, $taxonomy );
		}

		$after = $dry_run ? $before : wp_get_object_terms( (int) $post->ID, $taxonomy, array( 'fields' => 'ids' ) );

		return AdminWriteAbilityHelper::finalize(
			self::NAME,
			$input,
			'post',
			(int) $post->ID,
			wp_json_encode( $before ) ?: '[]',
			wp_json_encode( $after ) ?: '[]',
			array(),
			true
		);
	}
}
