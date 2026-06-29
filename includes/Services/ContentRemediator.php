<?php
/**
 * HTML content remediation helpers.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class ContentRemediator {

	/**
	 * @return array{content: string, changes: array<int, array<string, string>>}
	 */
	public function fix_mixed_content( string $content ): array {
		$changes = array();
		$pattern = '#http://(zaninisoftware\.com/[^"\'\s<>]+)#i';

		$new_content = preg_replace_callback(
			$pattern,
			static function ( array $matches ) use ( &$changes ): string {
				$before = 'http://' . $matches[1];
				$after  = 'https://' . $matches[1];
				$changes[] = array(
					'field'  => 'content.url',
					'before' => $before,
					'after'  => $after,
				);

				return $after;
			},
			$content
		);

		return array(
			'content' => is_string( $new_content ) ? $new_content : $content,
			'changes' => $changes,
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $updates
	 * @return array{content: string, changes: array<int, array<string, string>>}
	 */
	public function update_alt_text( string $content, array $updates ): array {
		$changes = array();

		if ( ! class_exists( 'DOMDocument' ) ) {
			return array( 'content' => $content, 'changes' => $changes );
		}

		$dom = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();

		$images = $dom->getElementsByTagName( 'img' );
		foreach ( $updates as $update ) {
			$alt       = (string) ( $update['alt_text'] ?? '' );
			$media_id  = isset( $update['media_id'] ) ? (int) $update['media_id'] : 0;
			$img_class = (string) ( $update['img_class'] ?? '' );

			foreach ( $images as $img ) {
				if ( ! $img instanceof \DOMElement ) {
					continue;
				}

				$class = $img->getAttribute( 'class' );
				$match = false;

				if ( $media_id > 0 && str_contains( $class, 'wp-image-' . $media_id ) ) {
					$match = true;
				} elseif ( $img_class !== '' && str_contains( $class, $img_class ) ) {
					$match = true;
				}

				if ( ! $match ) {
					continue;
				}

				$before = $img->getAttribute( 'alt' );
				$img->setAttribute( 'alt', $alt );
				$changes[] = array(
					'field'  => 'img.alt',
					'before' => $before,
					'after'  => $alt,
				);
			}
		}

		$html = $dom->saveHTML();
		$html = is_string( $html ) ? preg_replace( '/^<\?xml encoding="utf-8" \?>/', '', $html ) : $content;

		return array(
			'content' => is_string( $html ) ? $html : $content,
			'changes' => $changes,
		);
	}

	/**
	 * @return array{content: string, changes: array<int, array<string, string>>}
	 */
	public function cleanup_homepage_urls( string $content ): array {
		$changes = array();
		// Remove bare URLs on their own lines in latest-posts blocks while keeping anchor tags.
		$pattern = '#<li>\s*https?://zaninisoftware\.com/[^\s<]+?\s*</li>#i';
		$new     = preg_replace(
			$pattern,
			'',
			$content,
			-1,
			$count
		);

		if ( $count > 0 ) {
			$changes[] = array(
				'field'  => 'content.raw_urls',
				'before' => (string) $count . ' raw URL list item(s)',
				'after'  => 'removed',
			);
		}

		return array(
			'content' => is_string( $new ) ? $new : $content,
			'changes' => $changes,
		);
	}

	/**
	 * @param array<int, array{old_media_id: int, new_media_id: int}> $replacements
	 * @return array{content: string, changes: array<int, array<string, string>>}
	 */
	public function replace_media_references( string $content, array $replacements ): array {
		$changes = array();

		foreach ( $replacements as $replacement ) {
			$old_id = (int) ( $replacement['old_media_id'] ?? 0 );
			$new_id = (int) ( $replacement['new_media_id'] ?? 0 );
			if ( $old_id <= 0 || $new_id <= 0 ) {
				continue;
			}

			$old_attachment = wp_get_attachment_url( $old_id );
			$new_attachment = wp_get_attachment_url( $new_id );
			if ( ! $old_attachment || ! $new_attachment ) {
				continue;
			}

			if ( str_contains( $content, $old_attachment ) ) {
				$content   = str_replace( $old_attachment, $new_attachment, $content );
				$changes[] = array(
					'field'  => 'content.media_url',
					'before' => $old_attachment,
					'after'  => $new_attachment,
				);
			}

			$class_from = 'wp-image-' . $old_id;
			$class_to   = 'wp-image-' . $new_id;
			if ( str_contains( $content, $class_from ) ) {
				$content   = str_replace( $class_from, $class_to, $content );
				$changes[] = array(
					'field'  => 'content.media_class',
					'before' => $class_from,
					'after'  => $class_to,
				);
			}
		}

		return array(
			'content' => $content,
			'changes' => $changes,
		);
	}
}
