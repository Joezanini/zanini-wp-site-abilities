<?php
/**
 * Taxonomies: list terms.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Taxonomies;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;

final class ListTerms {

	public const NAME = 'zanini-site/list-terms';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'List Terms', 'zanini-site-abilities' ),
				'description'         => __( 'List categories or tags.', 'zanini-site-abilities' ),
				'category'            => 'taxonomies',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'taxonomy' => array( 'type' => 'string', 'enum' => array( 'category', 'post_tag' ) ),
						'search'   => array( 'type' => 'string' ),
					),
					'required'   => array( 'taxonomy' ),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => array( AbilityRegistrar::class, 'can_read' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function execute( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$taxonomy = (string) ( $input['taxonomy'] ?? 'category' );
		$terms    = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'search'     => ! empty( $input['search'] ) ? (string) $input['search'] : '',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array( 'terms' => array() );
		}

		$items = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$items[] = self::format_term( $term );
		}

		return array( 'terms' => $items );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function format_term( \WP_Term $term ): array {
		return array(
			'id'       => (int) $term->term_id,
			'taxonomy' => $term->taxonomy,
			'name'     => $term->name,
			'slug'     => $term->slug,
			'count'    => (int) $term->count,
		);
	}
}
