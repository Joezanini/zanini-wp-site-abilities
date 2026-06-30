<?php
/**
 * Approved audit finding / batch registry.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class ApprovalRegistry {

	public const OPTION_KEY        = 'zanini_site_approved_findings';
	public const TOKENS_OPTION_KEY = 'zanini_site_operation_tokens';

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION_KEY, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * @param array<string, mixed> $reference
	 */
	public function register( array $reference ): bool {
		$references = $this->all();
		$id         = (string) ( $reference['reference_id'] ?? '' );

		if ( '' === $id ) {
			return false;
		}

		foreach ( $references as $existing ) {
			if ( ( $existing['reference_id'] ?? '' ) === $id ) {
				return false;
			}
		}

		$reference['approved_at'] = $reference['approved_at'] ?? gmdate( 'c' );
		$reference['approved_by'] = $reference['approved_by'] ?? get_current_user_id();

		$references[] = $reference;

		return update_option( self::OPTION_KEY, $references, false );
	}

	public function revoke( string $reference_id ): bool {
		$references = array_values(
			array_filter(
				$this->all(),
				static fn( array $item ): bool => ( $item['reference_id'] ?? '' ) !== $reference_id
			)
		);

		return update_option( self::OPTION_KEY, $references, false );
	}

	public function is_approved_finding( string $finding_id ): bool {
		foreach ( $this->all() as $reference ) {
			if ( $this->is_expired( $reference ) ) {
				continue;
			}

			$type = $reference['reference_type'] ?? '';
			$ids  = $reference['finding_ids'] ?? array();

			if ( 'finding' === $type && in_array( $finding_id, $ids, true ) ) {
				return true;
			}

			if ( 'batch' === $type && in_array( $finding_id, $ids, true ) ) {
				return true;
			}
		}

		return false;
	}

	public function is_approved_batch( string $batch_id ): bool {
		foreach ( $this->all() as $reference ) {
			if ( $this->is_expired( $reference ) ) {
				continue;
			}

			if ( 'batch' === ( $reference['reference_type'] ?? '' ) && ( $reference['reference_id'] ?? '' ) === $batch_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param array<string, mixed> $reference
	 */
	private function is_expired( array $reference ): bool {
		$expires = $reference['expires_at'] ?? null;
		if ( ! $expires ) {
			return false;
		}

		return strtotime( (string) $expires ) < time();
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function all_tokens(): array {
		$stored = get_option( self::TOKENS_OPTION_KEY, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>|false
	 */
	public function issue_operation_token( array $args ) {
		$scope = (string) ( $args['scope'] ?? '' );
		if ( '' === $scope ) {
			return false;
		}

		$hours   = max( 1, (int) ( $args['expires_in_hours'] ?? 24 ) );
		$token_id = 'op-' . wp_generate_uuid4();

		$token = array(
			'token_id'          => $token_id,
			'scope'             => $scope,
			'allowed_abilities' => is_array( $args['allowed_abilities'] ?? null ) ? $args['allowed_abilities'] : array(),
			'approved_at'       => gmdate( 'c' ),
			'approved_by'       => (int) ( $args['approved_by'] ?? get_current_user_id() ),
			'expires_at'        => gmdate( 'c', time() + ( $hours * HOUR_IN_SECONDS ) ),
			'used_at'           => null,
			'note'              => isset( $args['note'] ) ? (string) $args['note'] : '',
		);

		$tokens   = $this->all_tokens();
		$tokens[] = $token;

		if ( ! update_option( self::TOKENS_OPTION_KEY, $tokens, false ) ) {
			return false;
		}

		return array(
			'token_id'   => $token_id,
			'expires_at' => $token['expires_at'],
		);
	}

	/**
	 * @return true|\WP_Error
	 */
	public function validate_operation_token( string $token_id, ?string $ability_name = null ) {
		$token = $this->find_token( $token_id );
		if ( null === $token ) {
			return new \WP_Error(
				'approval_required',
				__( 'The operation_token is not valid.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'operation_token' => $token_id )
			);
		}

		if ( $this->is_expired( $token ) ) {
			return new \WP_Error(
				'approval_required',
				__( 'The operation_token has expired.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'operation_token' => $token_id )
			);
		}

		if ( ! empty( $token['used_at'] ) ) {
			return new \WP_Error(
				'approval_required',
				__( 'The operation_token has already been used.', 'zanini-site-abilities' ),
				array( 'status' => 403, 'operation_token' => $token_id )
			);
		}

		$allowed = $token['allowed_abilities'] ?? array();
		if ( is_array( $allowed ) && $allowed !== array() && null !== $ability_name ) {
			if ( ! in_array( $ability_name, $allowed, true ) ) {
				return new \WP_Error(
					'approval_required',
					__( 'The operation_token is not allowed for this ability.', 'zanini-site-abilities' ),
					array( 'status' => 403, 'operation_token' => $token_id, 'ability_name' => $ability_name )
				);
			}
		}

		return true;
	}

	public function consume_operation_token( string $token_id ): bool {
		$tokens  = $this->all_tokens();
		$updated = false;

		foreach ( $tokens as &$token ) {
			if ( ( $token['token_id'] ?? '' ) !== $token_id ) {
				continue;
			}

			$token['used_at'] = gmdate( 'c' );
			$updated          = true;
			break;
		}
		unset( $token );

		if ( ! $updated ) {
			return false;
		}

		return update_option( self::TOKENS_OPTION_KEY, $tokens, false );
	}

	public function revoke_operation_token( string $token_id ): bool {
		$tokens = array_values(
			array_filter(
				$this->all_tokens(),
				static fn( array $item ): bool => ( $item['token_id'] ?? '' ) !== $token_id
			)
		);

		return update_option( self::TOKENS_OPTION_KEY, $tokens, false );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function find_token( string $token_id ): ?array {
		foreach ( $this->all_tokens() as $token ) {
			if ( ( $token['token_id'] ?? '' ) === $token_id ) {
				return $token;
			}
		}

		return null;
	}
}
