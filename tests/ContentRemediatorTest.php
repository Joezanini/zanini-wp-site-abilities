<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Services\ContentRemediator;

final class ContentRemediatorTest extends TestCase {

	public function test_fix_mixed_content_rewrites_http_urls(): void {
		$html  = '<img src="http://zaninisoftware.com/wp-content/uploads/test.png" />';
		$fixer = new ContentRemediator();
		$out   = $fixer->fix_mixed_content( $html );

		$this->assertStringContainsString( 'https://zaninisoftware.com', $out['content'] );
		$this->assertNotEmpty( $out['changes'] );
	}
}
