<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Services\BlockMarkupValidator;

final class BlockMarkupValidatorTest extends TestCase {

	public function test_accepts_block_markup(): void {
		$validator = new BlockMarkupValidator();
		$content   = '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->';
		$this->assertTrue( $validator->validate( $content ) );
	}

	public function test_rejects_plain_html_fragment(): void {
		$validator = new BlockMarkupValidator();
		$result    = $validator->validate( '<p>Hello without blocks</p>' );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'invalid_block_markup', $result->get_error_code() );
	}

	public function test_accepts_empty_content(): void {
		$validator = new BlockMarkupValidator();
		$this->assertTrue( $validator->validate( '' ) );
	}
}
