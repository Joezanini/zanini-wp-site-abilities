<?php
/**
 * Uninstall handler — drops change log table when plugin is deleted.
 *
 * @package ZaniniSiteAbilities
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$table = $wpdb->prefix . 'zanini_change_log';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

delete_option( 'zanini_site_approved_findings' );
