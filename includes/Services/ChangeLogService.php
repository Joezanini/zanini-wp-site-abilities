<?php
/**
 * Persisted change log operations.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

use ZaniniSiteAbilities\Database\ChangeLogTable;

final class ChangeLogService {

	/**
	 * @param array<string, mixed> $data
	 */
	public function insert( array $data ): int {
		global $wpdb;

		$wpdb->insert(
			ChangeLogTable::table_name(),
			array(
				'finding_id'         => $data['finding_id'] ?? null,
				'batch_id'           => $data['batch_id'] ?? null,
				'operation_token_id' => $data['operation_token_id'] ?? null,
				'operation_type'     => $data['operation_type'] ?? null,
				'ability_name'       => $data['ability_name'],
				'resource_type'      => $data['resource_type'],
				'resource_id'        => $data['resource_id'],
				'status'             => $data['status'],
				'before_summary'     => $data['before_summary'],
				'after_summary'      => $data['after_summary'] ?? null,
				'error_message'      => $data['error_message'] ?? null,
				'operator_user_id'   => $data['operator_user_id'] ?? get_current_user_id(),
				'created_at'         => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * @param array<string, mixed> $filters
	 * @return array<int, array<string, mixed>>
	 */
	public function query( array $filters ): array {
		global $wpdb;

		$table  = ChangeLogTable::table_name();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $filters['finding_id'] ) ) {
			$where[]  = 'finding_id = %s';
			$params[] = $filters['finding_id'];
		}

		if ( ! empty( $filters['batch_id'] ) ) {
			$where[]  = 'batch_id = %s';
			$params[] = $filters['batch_id'];
		}

		if ( ! empty( $filters['resource_type'] ) ) {
			$where[]  = 'resource_type = %s';
			$params[] = $filters['resource_type'];
		}

		if ( ! empty( $filters['resource_id'] ) ) {
			$where[]  = 'resource_id = %d';
			$params[] = (int) $filters['resource_id'];
		}

		if ( ! empty( $filters['since'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = $filters['since'];
		}

		if ( ! empty( $filters['until'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = $filters['until'];
		}

		$sql = 'SELECT * FROM ' . $table . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY created_at DESC LIMIT 100';

		if ( $params ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $wpdb->prepare( $sql, ...$params );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}
}
