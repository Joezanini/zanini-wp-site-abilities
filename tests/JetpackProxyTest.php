<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Mcp\ProxyRegistry;

final class JetpackProxyTest extends TestCase {

	public function test_proxy_map_has_eight_entries(): void {
		$map = ProxyRegistry::proxy_map();
		$this->assertCount( 8, $map );
		$this->assertArrayHasKey( 'zanini-site/jetpack-list-forms', $map );
		$this->assertSame( 'jetpack-forms/list-forms', $map['zanini-site/jetpack-list-forms'] );
	}

	public function test_proxy_names_match_map_keys(): void {
		$this->assertSame( array_keys( ProxyRegistry::proxy_map() ), ProxyRegistry::proxy_names() );
	}
}
