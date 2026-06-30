<?php
/**
 * v2.0 change log schema migration.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Database;

final class ChangeLogMigration_v2 {

	public static function migrate(): void {
		global $wpdb;

		$table = ChangeLogTable::table_name();
		$cols  = array(
			'operation_token_id' => 'varchar(64) DEFAULT NULL',
			'operation_type'     => 'varchar(64) DEFAULT NULL',
		);

		foreach ( $cols as $column => $definition ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$exists = $wpdb->get_results( $wpdb->prepare( 'SHOW COLUMNS FROM `' . $table . '` LIKE %s', $column ) );
			if ( empty( $exists ) ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}" );
			}
		}
	}
}
