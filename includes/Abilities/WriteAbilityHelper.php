<?php
/**
 * Shared write-ability persistence helpers.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities;

use ZaniniSiteAbilities\Services\ChangeLogService;
use ZaniniSiteAbilities\Services\WriteGate;

final class WriteAbilityHelper {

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
		$gate    = new WriteGate();
		$dry_run = $gate->is_dry_run( $input );
		$log_id  = null;

		if ( ! $dry_run ) {
			$log = new ChangeLogService();
			$log_id = $log->insert(
				array(
					'finding_id'     => $input['finding_id'] ?? null,
					'batch_id'       => $input['batch_id'] ?? null,
					'ability_name'   => $ability_name,
					'resource_type'  => $resource_type,
					'resource_id'    => $resource_id,
					'status'         => $success ? 'success' : 'failure',
					'before_summary' => $before_summary,
					'after_summary'  => $after_summary,
				)
			);
		} else {
			$log = new ChangeLogService();
			$log_id = $log->insert(
				array(
					'finding_id'     => $input['finding_id'] ?? null,
					'batch_id'       => $input['batch_id'] ?? null,
					'ability_name'   => $ability_name,
					'resource_type'  => $resource_type,
					'resource_id'    => $resource_id,
					'status'         => 'dry_run',
					'before_summary' => $before_summary,
					'after_summary'  => $after_summary,
				)
			);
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
