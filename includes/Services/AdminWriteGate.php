<?php
/**
 * Admin write gate: hybrid approval (finding, batch, or operation token).
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class AdminWriteGate {

	public function __construct(
		private readonly ApprovalRegistry $approvals = new ApprovalRegistry()
	) {
	}

	/**
	 * @param array<string, mixed> $input
	 * @return true|\WP_Error
	 */
	public function validate( array $input, string $capability, ?string $ability_name = null ) {
		if ( ! current_user_can( $capability ) ) {
			return new \WP_Error(
				'permission_denied',
				__( 'Current user lacks required capability for this operation.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'required_capability' => $capability )
			);
		}

		$finding_id      = isset( $input['finding_id'] ) ? (string) $input['finding_id'] : '';
		$batch_id        = isset( $input['batch_id'] ) ? (string) $input['batch_id'] : '';
		$operation_token = isset( $input['operation_token'] ) ? (string) $input['operation_token'] : '';

		$refs = array_filter( array( $finding_id, $batch_id, $operation_token ), static fn( string $v ): bool => '' !== $v );
		if ( count( $refs ) !== 1 ) {
			return new \WP_Error(
				'approval_required',
				__( 'Provide exactly one of finding_id, batch_id, or operation_token.', 'zanini-site-abilities' ),
				array( 'status' => 403 )
			);
		}

		if ( '' !== $finding_id && ! $this->approvals->is_approved_finding( $finding_id ) ) {
			return new \WP_Error(
				'approval_required',
				__( 'The finding_id is not on the owner approved list.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'finding_id' => $finding_id )
			);
		}

		if ( '' !== $batch_id && ! $this->approvals->is_approved_batch( $batch_id ) ) {
			return new \WP_Error(
				'approval_required',
				__( 'The batch_id is not on the owner approved list.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'batch_id' => $batch_id )
			);
		}

		if ( '' !== $operation_token ) {
			$token_check = $this->approvals->validate_operation_token( $operation_token, $ability_name );
			if ( is_wp_error( $token_check ) ) {
				return $token_check;
			}
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $input
	 */
	public function is_dry_run( array $input ): bool {
		return ! empty( $input['dry_run'] );
	}
}
