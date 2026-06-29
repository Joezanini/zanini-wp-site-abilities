<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Services\ApprovalRegistry;

final class ApprovalRegistryTest extends TestCase {

	public function test_option_key_is_stable(): void {
		$this->assertSame( 'zanini_site_approved_findings', ApprovalRegistry::OPTION_KEY );
	}
}
