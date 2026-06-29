<?php
/**
 * Approved audit finding / batch registry.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

final class ApprovalRegistry {

	public const OPTION_KEY = 'zanini_site_approved_findings';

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
}
