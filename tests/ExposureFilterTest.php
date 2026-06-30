<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Abilities\Registry;
use ZaniniSiteAbilities\Mcp\ExposureFilter;

final class ExposureFilterTest extends TestCase {

	protected function tearDown(): void {
		remove_all_filters( ExposureFilter::HOOK );
		parent::tearDown();
	}

	public function test_filter_names_returns_all_by_default(): void {
		$names    = array( 'zanini-site/list-pages', 'zanini-site/list-posts' );
		$filtered = ExposureFilter::filter_names( $names );

		$this->assertSame( $names, $filtered );
	}

	public function test_filter_names_excludes_blocked_abilities(): void {
		add_filter(
			ExposureFilter::HOOK,
			static fn( bool $public, string $name ): bool => str_contains( $name, 'delete-' ) ? false : $public,
			10,
			2
		);

		$names    = array( 'zanini-site/list-pages', 'zanini-site/delete-content' );
		$filtered = ExposureFilter::filter_names( $names );

		$this->assertSame( array( 'zanini-site/list-pages' ), $filtered );
	}

	public function test_registry_mcp_public_matches_ability_count_by_default(): void {
		$this->assertSame( Registry::ability_names(), Registry::mcp_public_ability_names() );
	}
}
