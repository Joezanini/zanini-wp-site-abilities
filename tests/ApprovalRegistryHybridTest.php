<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Services\ApprovalRegistry;
use ZaniniSiteAbilities\Services\WriteGate;

final class ApprovalRegistryHybridTest extends TestCase {

	public function test_tokens_option_key_is_stable(): void {
		$this->assertSame( 'zanini_site_operation_tokens', ApprovalRegistry::TOKENS_OPTION_KEY );
	}

	public function test_write_gate_rejects_operation_token(): void {
		$gate   = new WriteGate( new ApprovalRegistry() );
		$result = $gate->validate(
			array(
				'operation_token' => 'op-test-token',
			),
			'edit_posts'
		);

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'approval_required', $result->get_error_code() );
	}
}
