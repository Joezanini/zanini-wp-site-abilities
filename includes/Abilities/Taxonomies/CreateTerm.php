<?php
/**
 * Taxonomies: create term.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Taxonomies;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class CreateTerm {

	public const NAME = 'zanini-site/create-term';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['taxonomy'] = array( 'type' => 'string', 'enum' => array( 'category', 'post_tag' ) );
		$props['name']     = array( 'type' => 'string' );
		$props['slug']     = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Create Term', 'zanini-site-abilities' ),
				'description'         => __( 'Create a category or tag.', 'zanini-site-abilities' ),
				'category'            => 'taxonomies',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'taxonomy', 'name' ) ),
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

		$dry_run = $gate->is_dry_run( $input );
		if ( $dry_run ) {
			return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'term', 0, 'new', 'dry_run', array(), true );
		}

		$result = wp_insert_term(
			(string) ( $input['name'] ?? '' ),
			(string) ( $input['taxonomy'] ?? 'category' ),
			array( 'slug' => ! empty( $input['slug'] ) ? (string) $input['slug'] : '' )
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$term = get_term( (int) $result['term_id'] );
		if ( ! $term instanceof \WP_Term ) {
			return new \WP_Error( 'create_failed', __( 'Term creation failed.', 'zanini-site-abilities' ) );
		}

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'term', (int) $term->term_id, 'new', $term->slug, array(), true ),
			array( 'term' => ListTerms::format_term( $term ) )
		);
	}
}
