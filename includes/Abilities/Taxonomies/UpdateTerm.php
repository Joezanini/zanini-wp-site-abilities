<?php
/**
 * Taxonomies: update term.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Taxonomies;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class UpdateTerm {

	public const NAME = 'zanini-site/update-term';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['id']       = array( 'type' => 'integer' );
		$props['taxonomy'] = array( 'type' => 'string', 'enum' => array( 'category', 'post_tag' ) );
		$props['name']     = array( 'type' => 'string' );
		$props['slug']     = array( 'type' => 'string' );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Update Term', 'zanini-site-abilities' ),
				'description'         => __( 'Update a category or tag.', 'zanini-site-abilities' ),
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

		$before  = ListTerms::format_term( $term );
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			$args = array();
			if ( isset( $input['name'] ) ) {
				$args['name'] = (string) $input['name'];
			}
			if ( isset( $input['slug'] ) ) {
				$args['slug'] = (string) $input['slug'];
			}
			$result = wp_update_term( (int) $term->term_id, $term->taxonomy, $args );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$term = get_term( (int) $term->term_id, $term->taxonomy );
		}

		if ( ! $term instanceof \WP_Term ) {
			return new \WP_Error( 'update_failed', __( 'Term update failed.', 'zanini-site-abilities' ) );
		}

		$after = ListTerms::format_term( $term );

		return array_merge(
			AdminWriteAbilityHelper::finalize( self::NAME, $input, 'term', (int) $term->term_id, $before['slug'], $after['slug'], array(), true ),
			array( 'term' => $after )
		);
	}
}
