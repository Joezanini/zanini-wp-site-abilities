<?php
/**
 * Registers ability categories and all plugin abilities.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

use ZaniniSiteAbilities\Abilities\Content\CleanupHomepageUrls;
use ZaniniSiteAbilities\Abilities\Content\FixMixedContent;
use ZaniniSiteAbilities\Abilities\Content\FixPageTitle;
use ZaniniSiteAbilities\Abilities\Content\UpdateAltText;
use ZaniniSiteAbilities\Abilities\Governance\QueryChangeLog;
use ZaniniSiteAbilities\Abilities\Governance\RegisterApprovedFindings;
use ZaniniSiteAbilities\Abilities\Inventory\ListForms;
use ZaniniSiteAbilities\Abilities\Inventory\ListPages;
use ZaniniSiteAbilities\Abilities\Inventory\ListPosts;
use ZaniniSiteAbilities\Abilities\Inventory\ListReferencedMedia;
use ZaniniSiteAbilities\Abilities\Media\AssignFeaturedImage;
use ZaniniSiteAbilities\Abilities\Media\ConvertImageFormat;
use ZaniniSiteAbilities\Abilities\Media\OptimizeImage;
use ZaniniSiteAbilities\Abilities\Media\UpdateMediaReferences;

final class Registry {

	/**
	 * @return array<int, string>
	 */
	public static function ability_names(): array {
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
		);
	}

	public static function register_hooks(): void {
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
	}

	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		$categories = array(
			'inventory'  => __( 'Site Inventory', 'zanini-site-abilities' ),
			'content'    => __( 'Content Remediation', 'zanini-site-abilities' ),
			'media'      => __( 'Media Remediation', 'zanini-site-abilities' ),
			'governance' => __( 'Governance', 'zanini-site-abilities' ),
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
	}
}
