<?php
/**
 * WP-CLI: zanini-site matrix verify
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Cli;

use ZaniniSiteAbilities\Services\CapabilityMatrixGenerator;

final class MatrixCommand {

	/**
	 * Verify admin capability matrix coverage.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: table, json. Default json.
	 *
	 * @param array<int, string>    $args
	 * @param array<string, mixed>  $assoc_args
	 */
	public function verify( array $args, array $assoc_args ): void {
		$generator = new CapabilityMatrixGenerator();
		$result    = $generator->verify();
		$format    = (string) ( $assoc_args['format'] ?? 'json' );

		if ( 'json' === $format ) {
			\WP_CLI::line( wp_json_encode( $result, JSON_PRETTY_PRINT ) ?: '{}' );
			return;
		}

		\WP_CLI\Utils\format_items(
			'table',
			$result['rows'],
			array( 'domain', 'task', 'target', 'ability', 'status' )
		);
		\WP_CLI::success( sprintf( 'Coverage: %s%%', round( (float) $result['coverage_pct'] * 100, 2 ) ) );
	}
}
