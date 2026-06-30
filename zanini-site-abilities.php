<?php
/**
 * Plugin Name:       Zanini Site Abilities
 * Plugin URI:        https://github.com/Joezanini/zanini-wp-site-abilities
 * Description:       Site-management abilities for AI agents via WordPress Abilities API and MCP.
 * Version:           2.0.1
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            Zanini Software
 * License:           GPL-2.0-or-later
 * Text Domain:       zanini-site-abilities
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZANINI_SITE_ABILITIES_VERSION', '2.0.1' );
define( 'ZANINI_SITE_ABILITIES_FILE', __FILE__ );
define( 'ZANINI_SITE_ABILITIES_PATH', plugin_dir_path( __FILE__ ) );

$autoload = ZANINI_SITE_ABILITIES_PATH . 'vendor/autoload.php';
if ( file_exists( $autoload ) ) {
	require_once $autoload;
} else {
	require_once ZANINI_SITE_ABILITIES_PATH . 'includes/autoload.php';
}

\ZaniniSiteAbilities\Plugin::instance()->boot();
