<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Database\ChangeLogTable;

final class ChangeLogServiceTest extends TestCase {

	public function test_table_name_suffix(): void {
		if ( ! isset( $GLOBALS['wpdb'] ) ) {
			$GLOBALS['wpdb'] = (object) array( 'prefix' => 'wp_' );
		}

		$this->assertStringEndsWith( 'zanini_change_log', ChangeLogTable::table_name() );
	}
}
