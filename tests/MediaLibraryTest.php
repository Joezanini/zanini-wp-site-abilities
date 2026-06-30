<?php
/**
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Tests;

use PHPUnit\Framework\TestCase;
use ZaniniSiteAbilities\Abilities\MediaLibrary\SearchMedia;
use ZaniniSiteAbilities\Abilities\MediaLibrary\UploadMedia;
use ZaniniSiteAbilities\Services\SettingsAllowlist;

final class MediaLibraryTest extends TestCase {

	public function test_media_library_ability_names(): void {
		$this->assertSame( 'zanini-site/search-media', SearchMedia::NAME );
		$this->assertSame( 'zanini-site/upload-media', UploadMedia::NAME );
	}

	public function test_settings_allowlist_count(): void {
		$this->assertGreaterThanOrEqual( 10, count( SettingsAllowlist::options() ) );
		$this->assertTrue( SettingsAllowlist::is_allowed( 'blogname' ) );
		$this->assertFalse( SettingsAllowlist::is_allowed( 'active_plugins' ) );
	}
}
