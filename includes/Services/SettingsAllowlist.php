<?php
/**
 * Allowlisted WordPress options for get/update settings abilities.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class SettingsAllowlist {

	/**
	 * @return array<string, string>
	 */
	public static function options(): array {
		return array(
			'blogname'                  => 'string',
			'blogdescription'           => 'string',
			'admin_email'               => 'string',
			'timezone_string'           => 'string',
			'date_format'               => 'string',
			'time_format'               => 'string',
			'start_of_week'             => 'integer',
			'show_on_front'             => 'string',
			'page_on_front'             => 'integer',
			'page_for_posts'            => 'integer',
			'posts_per_page'            => 'integer',
			'blog_public'               => 'integer',
			'default_comment_status'    => 'string',
			'comment_moderation'        => 'integer',
			'require_name_email'        => 'integer',
			'permalink_structure'       => 'string',
			'category_base'             => 'string',
			'tag_base'                  => 'string',
			'wp_page_for_privacy_policy' => 'integer',
		);
	}

	public static function is_allowed( string $option_name ): bool {
		return array_key_exists( $option_name, self::options() );
	}
}
