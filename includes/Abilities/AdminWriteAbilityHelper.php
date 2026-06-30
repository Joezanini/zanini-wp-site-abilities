<?php
/**
 * Shared admin write-ability persistence helpers.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

use ZaniniSiteAbilities\Services\AdminWriteGate;
use ZaniniSiteAbilities\Services\ApprovalRegistry;
use ZaniniSiteAbilities\Services\ChangeLogService;
use ZaniniSiteAbilities\Services\WriteGate;

final class AdminWriteAbilityHelper {

	/**
	 * @return array<string, mixed>
	 */
	public static function approval_schema_properties(): array {
		return array(
			'finding_id'      => array( 'type' => 'string' ),
			'batch_id'        => array( 'type' => 'string' ),
			'operation_token' => array( 'type' => 'string' ),
			'dry_run'         => array( 'type' => 'boolean', 'default' => false ),
		);
	}

	/**
	 * @param array<string, mixed> $input
	 * @param array<int, array<string, string>> $changes
	 * @return array<string, mixed>
	 */
	public static function finalize(
		string $ability_name,
		array $input,
		string $resource_type,
		int $resource_id,
		string $before_summary,
		string $after_summary,
		array $changes,
		bool $success
	): array {
		$gate       = new AdminWriteGate();
		$dry_run    = $gate->is_dry_run( $input );
		$log_id     = null;
		$token_id   = isset( $input['operation_token'] ) ? (string) $input['operation_token'] : '';
		$operation_type = null;

		if ( '' !== $token_id ) {
			$registry = new ApprovalRegistry();
			foreach ( $registry->all_tokens() as $token ) {
				if ( ( $token['token_id'] ?? '' ) === $token_id ) {
					$operation_type = (string) ( $token['scope'] ?? '' );
					break;
				}
			}
		}

		$log_data = array(
			'finding_id'         => $input['finding_id'] ?? null,
			'batch_id'           => $input['batch_id'] ?? null,
			'operation_token_id' => '' !== $token_id ? $token_id : null,
			'operation_type'     => $operation_type,
			'ability_name'       => $ability_name,
			'resource_type'      => $resource_type,
			'resource_id'        => $resource_id,
			'status'             => $dry_run ? 'dry_run' : ( $success ? 'success' : 'failure' ),
			'before_summary'     => $before_summary,
			'after_summary'      => $after_summary,
		);

		$log    = new ChangeLogService();
		$log_id = $log->insert( $log_data );

		if ( ! $dry_run && $success && '' !== $token_id ) {
			( new ApprovalRegistry() )->consume_operation_token( $token_id );
		}

		return WriteGate::remediation_result(
			array(
				'success'       => $success,
				'dry_run'       => $dry_run,
				'changes'       => $changes,
				'change_log_id' => $log_id,
			)
		);
	}
}
