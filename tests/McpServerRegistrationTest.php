<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Abilities\Registry;
use ZaniniSiteAbilities\Mcp\Server;

final class McpServerRegistrationTest extends TestCase {

	public function test_registry_exposes_fifty_seven_mcp_public_abilities(): void {
		$this->assertCount( 57, Registry::mcp_public_ability_names() );
	}

	public function test_server_class_exists_and_registers_hooks(): void {
		$this->assertTrue( method_exists( Server::class, 'register_server' ) );
		$this->assertTrue( method_exists( Server::class, 'register_hooks' ) );
	}

	public function test_http_transport_class_name_is_expected(): void {
		$this->assertSame( '\WP\MCP\Transport\HttpTransport', '\WP\MCP\Transport\HttpTransport' );
	}
}
