<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\CreatePage;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\GetPage;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\TrashContent;

final class ContentLifecycleTest extends TestCase {

	public function test_content_lifecycle_ability_names(): void {
		$this->assertSame( 'zanini-site/get-page', GetPage::NAME );
		$this->assertSame( 'zanini-site/create-page', CreatePage::NAME );
		$this->assertSame( 'zanini-site/trash-content', TrashContent::NAME );
	}

	public function test_mcp_tool_name_pattern(): void {
		$tool = str_replace( '/', '-', GetPage::NAME );
		$this->assertSame( 'zanini-site-get-page', $tool );
	}
}
