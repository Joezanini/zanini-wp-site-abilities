<?php
/**
 * Registers ability categories and all plugin abilities.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

use ZaniniSiteAbilities\Abilities\Administration\ActivatePlugin;
use ZaniniSiteAbilities\Abilities\Administration\DeactivatePlugin;
use ZaniniSiteAbilities\Abilities\Administration\ListPlugins;
use ZaniniSiteAbilities\Abilities\Administration\ListUsers;
use ZaniniSiteAbilities\Abilities\Administration\ModerateComment;
use ZaniniSiteAbilities\Abilities\Administration\UpdatePlugin;
use ZaniniSiteAbilities\Abilities\Administration\UpdateTheme;
use ZaniniSiteAbilities\Abilities\Content\CleanupHomepageUrls;
use ZaniniSiteAbilities\Abilities\Content\FixMixedContent;
use ZaniniSiteAbilities\Abilities\Content\FixPageTitle;
use ZaniniSiteAbilities\Abilities\Content\UpdateAltText;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\CreatePage;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\CreatePost;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\DeleteContent;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\GetPage;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\GetPost;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\RestoreContent;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\TrashContent;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\UpdatePage;
use ZaniniSiteAbilities\Abilities\ContentLifecycle\UpdatePost;
use ZaniniSiteAbilities\Abilities\Governance\IntrospectCapabilities;
use ZaniniSiteAbilities\Abilities\Governance\QueryChangeLog;
use ZaniniSiteAbilities\Abilities\Governance\RegisterApprovedFindings;
use ZaniniSiteAbilities\Abilities\Governance\RegisterOperationToken;
use ZaniniSiteAbilities\Abilities\Inventory\ListForms;
use ZaniniSiteAbilities\Abilities\Inventory\ListPages;
use ZaniniSiteAbilities\Abilities\Inventory\ListPosts;
use ZaniniSiteAbilities\Abilities\Inventory\ListReferencedMedia;
use ZaniniSiteAbilities\Abilities\Media\AssignFeaturedImage;
use ZaniniSiteAbilities\Abilities\Media\ConvertImageFormat;
use ZaniniSiteAbilities\Abilities\Media\OptimizeImage;
use ZaniniSiteAbilities\Abilities\Media\UpdateMediaReferences;
use ZaniniSiteAbilities\Abilities\MediaLibrary\SearchMedia;
use ZaniniSiteAbilities\Abilities\MediaLibrary\TrashMedia;
use ZaniniSiteAbilities\Abilities\MediaLibrary\UpdateMediaMeta;
use ZaniniSiteAbilities\Abilities\MediaLibrary\UploadMedia;
use ZaniniSiteAbilities\Abilities\Navigation\CreateMenu;
use ZaniniSiteAbilities\Abilities\Navigation\DeleteMenu;
use ZaniniSiteAbilities\Abilities\Navigation\ListMenus;
use ZaniniSiteAbilities\Abilities\Navigation\ManageMenuItems;
use ZaniniSiteAbilities\Abilities\Navigation\UpdateMenu;
use ZaniniSiteAbilities\Abilities\Settings\GetSettings;
use ZaniniSiteAbilities\Abilities\Settings\UpdateSettings;
use ZaniniSiteAbilities\Abilities\Taxonomies\AssignPostTerms;
use ZaniniSiteAbilities\Abilities\Taxonomies\CreateTerm;
use ZaniniSiteAbilities\Abilities\Taxonomies\DeleteTerm;
use ZaniniSiteAbilities\Abilities\Taxonomies\ListTerms;
use ZaniniSiteAbilities\Abilities\Taxonomies\RemovePostTerms;
use ZaniniSiteAbilities\Abilities\Taxonomies\UpdateTerm;
use ZaniniSiteAbilities\Mcp\ExposureFilter;
use ZaniniSiteAbilities\Mcp\ProxyRegistry;

final class Registry {

	/**
	 * @return array<int, string>
	 */
	public static function native_ability_names(): array {
		return array(
			ListPages::NAME,
			ListPosts::NAME,
			ListReferencedMedia::NAME,
			ListForms::NAME,
			FixMixedContent::NAME,
			UpdateAltText::NAME,
			FixPageTitle::NAME,
			CleanupHomepageUrls::NAME,
			OptimizeImage::NAME,
			AssignFeaturedImage::NAME,
			ConvertImageFormat::NAME,
			UpdateMediaReferences::NAME,
			RegisterApprovedFindings::NAME,
			QueryChangeLog::NAME,
			GetPage::NAME,
			GetPost::NAME,
			CreatePage::NAME,
			CreatePost::NAME,
			UpdatePage::NAME,
			UpdatePost::NAME,
			TrashContent::NAME,
			RestoreContent::NAME,
			DeleteContent::NAME,
			SearchMedia::NAME,
			UploadMedia::NAME,
			UpdateMediaMeta::NAME,
			TrashMedia::NAME,
			ListTerms::NAME,
			CreateTerm::NAME,
			UpdateTerm::NAME,
			DeleteTerm::NAME,
			AssignPostTerms::NAME,
			RemovePostTerms::NAME,
			ListMenus::NAME,
			CreateMenu::NAME,
			UpdateMenu::NAME,
			DeleteMenu::NAME,
			ManageMenuItems::NAME,
			GetSettings::NAME,
			UpdateSettings::NAME,
			RegisterOperationToken::NAME,
			IntrospectCapabilities::NAME,
			ListPlugins::NAME,
			ActivatePlugin::NAME,
			DeactivatePlugin::NAME,
			UpdatePlugin::NAME,
			UpdateTheme::NAME,
			ListUsers::NAME,
			ModerateComment::NAME,
		);
	}

	/**
	 * @return array<int, string>
	 */
	public static function ability_names(): array {
		return array_merge( self::native_ability_names(), ProxyRegistry::proxy_names() );
	}

	/**
	 * Ability names exposed via MCP (adapter meta + custom server tools).
	 *
	 * @return array<int, string>
	 */
	public static function mcp_public_ability_names(): array {
		return ExposureFilter::filter_names( self::ability_names() );
	}

	public static function register_hooks(): void {
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
		ProxyRegistry::register_hooks();
	}

	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		$categories = array(
			'inventory'         => __( 'Site Inventory', 'zanini-site-abilities' ),
			'content'           => __( 'Content Remediation', 'zanini-site-abilities' ),
			'content-lifecycle' => __( 'Content Lifecycle', 'zanini-site-abilities' ),
			'media'             => __( 'Media Remediation', 'zanini-site-abilities' ),
			'media-library'     => __( 'Media Library', 'zanini-site-abilities' ),
			'taxonomies'        => __( 'Taxonomies', 'zanini-site-abilities' ),
			'navigation'        => __( 'Navigation', 'zanini-site-abilities' ),
			'settings'          => __( 'Site Settings', 'zanini-site-abilities' ),
			'forms-proxy'       => __( 'Jetpack Forms (Proxy)', 'zanini-site-abilities' ),
			'governance'        => __( 'Governance', 'zanini-site-abilities' ),
			'administration'      => __( 'Administration', 'zanini-site-abilities' ),
		);

		foreach ( $categories as $slug => $label ) {
			wp_register_ability_category(
				$slug,
				array(
					'label'       => $label,
					'description' => $label,
				)
			);
		}
	}

	public static function register_abilities(): void {
		ListPages::register();
		ListPosts::register();
		ListReferencedMedia::register();
		ListForms::register();
		FixMixedContent::register();
		UpdateAltText::register();
		FixPageTitle::register();
		CleanupHomepageUrls::register();
		OptimizeImage::register();
		AssignFeaturedImage::register();
		ConvertImageFormat::register();
		UpdateMediaReferences::register();
		RegisterApprovedFindings::register();
		QueryChangeLog::register();
		GetPage::register();
		GetPost::register();
		CreatePage::register();
		CreatePost::register();
		UpdatePage::register();
		UpdatePost::register();
		TrashContent::register();
		RestoreContent::register();
		DeleteContent::register();
		SearchMedia::register();
		UploadMedia::register();
		UpdateMediaMeta::register();
		TrashMedia::register();
		ListTerms::register();
		CreateTerm::register();
		UpdateTerm::register();
		DeleteTerm::register();
		AssignPostTerms::register();
		RemovePostTerms::register();
		ListMenus::register();
		CreateMenu::register();
		UpdateMenu::register();
		DeleteMenu::register();
		ManageMenuItems::register();
		GetSettings::register();
		UpdateSettings::register();
		RegisterOperationToken::register();
		IntrospectCapabilities::register();
		ListPlugins::register();
		ActivatePlugin::register();
		DeactivatePlugin::register();
		UpdatePlugin::register();
		UpdateTheme::register();
		ListUsers::register();
		ModerateComment::register();
	}
}
