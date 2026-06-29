<?php
/**
 * Spectra / UAG embedded form detection.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class FormParser {

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function parse_page_forms( \WP_Post $page ): array {
		$forms   = array();
		$content = $page->post_content;

		if ( preg_match_all( '/name="(uagb-form-[a-f0-9]+)"/', $content, $matches ) ) {
			$field_count = substr_count( $content, 'uagb-forms-input' );
			foreach ( array_unique( $matches[1] ) as $form_id ) {
				$forms[] = array(
					'id'          => $form_id,
					'source'      => 'spectra-embedded',
					'page_id'     => (int) $page->ID,
					'page_title'  => get_the_title( $page ),
					'field_count' => $field_count,
				);
			}
		}

		return $forms;
	}
}
