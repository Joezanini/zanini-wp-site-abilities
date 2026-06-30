<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Services\CapabilityMatrixGenerator;

final class CapabilityMatrixGeneratorTest extends TestCase {

	public function test_verify_returns_coverage_structure(): void {
		$generator = new CapabilityMatrixGenerator();
		$result    = $generator->verify();

		$this->assertArrayHasKey( 'coverage_pct', $result );
		$this->assertArrayHasKey( 'gaps', $result );
		$this->assertArrayHasKey( 'registered_tools', $result );
		$this->assertGreaterThanOrEqual( 0.0, (float) $result['coverage_pct'] );
		$this->assertGreaterThanOrEqual( 50, (int) $result['registered_tools'] );
	}

	public function test_export_json_includes_version(): void {
		$generator = new CapabilityMatrixGenerator();
		$export    = $generator->export_json();

		$this->assertArrayHasKey( 'plugin_version', $export );
		$this->assertArrayHasKey( 'coverage_pct', $export );
	}
}
