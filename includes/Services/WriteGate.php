<?php
/**
 * Write ability gate: approval, capability, dry-run.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class WriteGate {

	public function __construct(
		private readonly ApprovalRegistry $approvals = new ApprovalRegistry()
	) {
	}

	/**
	 * @param array<string, mixed> $input
	 * @return true|\WP_Error
	 */
	public function validate( array $input, string $capability ) {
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

		if ( '' !== $operation_token ) {
			return new \WP_Error(
				'approval_required',
				__( 'operation_token is not accepted for remediation writes. Use finding_id or batch_id.', 'zanini-site-abilities' ),
				array( 'status' => 403 )
			);
		}

		if ( '' === $finding_id && '' === $batch_id ) {
			return new \WP_Error(
				'approval_required',
				__( 'A valid audit finding_id or batch_id is required.', 'zanini-site-abilities' ),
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

		return true;
	}

	/**
	 * @param array<string, mixed> $input
	 */
	public function is_dry_run( array $input ): bool {
		return ! empty( $input['dry_run'] );
	}

	/**
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function remediation_result( array $payload ): array {
		$defaults = array(
			'success'       => false,
			'dry_run'       => false,
			'changes'       => array(),
			'change_log_id' => null,
			'warnings'      => array(
				__( 'Visitor-visible content may lag due to CDN or host caching. Verify via inventory abilities.', 'zanini-site-abilities' ),
			),
			'errors'        => array(),
		);

		return array_merge( $defaults, $payload );
	}
}
