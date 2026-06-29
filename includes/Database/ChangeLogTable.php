<?php
/**
 * Change log database table.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Database;

final class ChangeLogTable {

	public static function table_name(): string {
		global $wpdb;

		return $wpdb->prefix . 'zanini_change_log';
	}

	public static function install(): void {
		global $wpdb;

		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			finding_id varchar(128) DEFAULT NULL,
			batch_id varchar(128) DEFAULT NULL,
			ability_name varchar(191) NOT NULL,
			resource_type varchar(32) NOT NULL,
			resource_id bigint(20) unsigned NOT NULL,
			status varchar(32) NOT NULL,
			before_summary text NOT NULL,
			after_summary text DEFAULT NULL,
			error_message text DEFAULT NULL,
			operator_user_id bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY finding_id (finding_id),
			KEY batch_id (batch_id),
			KEY resource (resource_type, resource_id),
			KEY created_at (created_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}
