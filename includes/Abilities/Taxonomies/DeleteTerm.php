<?php
/**
 * Taxonomies: delete term.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Taxonomies;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class DeleteTerm {

	public const NAME = 'zanini-site/delete-term';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id']       = array( 'type' => 'integer' );
		$props['taxonomy'] = array( 'type' => 'string', 'enum' => array( 'category', 'post_tag' ) );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Delete Term', 'zanini-site-abilities' ),
				'description'         => __( 'Delete a category or tag.', 'zanini-site-abilities' ),
				'category'            => 'taxonomies',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'id', 'taxonomy' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'manage_categories' ),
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
		$check = $gate->validate( $input, 'manage_categories', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$term = get_term( (int) ( $input['id'] ?? 0 ), (string) ( $input['taxonomy'] ?? '' ) );
		if ( ! $term instanceof \WP_Term ) {
			return new \WP_Error( 'not_found', __( 'Term not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$dry_run = $gate->is_dry_run( $input );
		if ( ! $dry_run ) {
			$result = wp_delete_term( (int) $term->term_id, $term->taxonomy );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'term', (int) $term->term_id, $term->slug, 'deleted', array(), true );
	}
}
