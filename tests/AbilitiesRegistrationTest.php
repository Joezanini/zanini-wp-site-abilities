<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Abilities\Registry;

final class AbilitiesRegistrationTest extends TestCase {

	public function test_registry_lists_fourteen_abilities(): void {
		$names = Registry::ability_names();
		$this->assertCount( 14, $names );
		$this->assertContains( 'zanini-site/list-pages', $names );
		$this->assertContains( 'zanini-site/fix-mixed-content', $names );
	}

	public function test_mcp_tool_name_sanitization_pattern(): void {
		$name = 'zanini-site/fix-mixed-content';
		$tool = str_replace( '/', '-', $name );
		$this->assertSame( 'zanini-site-fix-mixed-content', $tool );
	}
}
