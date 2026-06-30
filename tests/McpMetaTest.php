<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Mcp\ExposureFilter;
use ZaniniSiteAbilities\Support\McpMeta;

final class McpMetaTest extends TestCase {

	protected function tearDown(): void {
		remove_all_filters( ExposureFilter::HOOK );
		parent::tearDown();
	}

	public function test_defaults_mark_ability_mcp_public(): void {
		$meta = McpMeta::defaults( 'zanini-site/list-pages', array( 'category' => 'inventory' ) );

		$this->assertTrue( $meta['mcp']['public'] );
		$this->assertSame( 'tool', $meta['mcp']['type'] );
	}

	public function test_merge_into_preserves_existing_meta_keys(): void {
		$merged = McpMeta::merge_into(
			'zanini-site/list-pages',
			array( 'show_in_rest' => true ),
			array()
		);

		$this->assertTrue( $merged['show_in_rest'] );
		$this->assertTrue( $merged['mcp']['public'] );
	}

	public function test_filter_hook_can_hide_ability_from_mcp(): void {
		add_filter(
			ExposureFilter::HOOK,
			static function ( bool $public, string $name ): bool {
				return 'zanini-site/delete-content' === $name ? false : $public;
			},
			10,
			2
		);

		$visible = McpMeta::defaults( 'zanini-site/list-pages' );
		$hidden  = McpMeta::defaults( 'zanini-site/delete-content' );

		$this->assertTrue( $visible['mcp']['public'] );
		$this->assertFalse( $hidden['mcp']['public'] );
	}
}
