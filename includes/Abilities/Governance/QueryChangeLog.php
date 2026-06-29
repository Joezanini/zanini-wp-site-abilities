<?php
/**
 * Governance: query change log.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Governance;

use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\ChangeLogService;

final class QueryChangeLog {

	public const NAME = 'zanini-site/query-change-log';

	public static function register(): void {
		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Query Change Log', 'zanini-site-abilities' ),
				'description'         => __( 'Query persisted remediation change log entries.', 'zanini-site-abilities' ),
				'category'            => 'governance',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'finding_id'    => array( 'type' => 'string' ),
						'batch_id'      => array( 'type' => 'string' ),
						'resource_type' => array( 'type' => 'string' ),
						'resource_id'   => array( 'type' => 'integer' ),
						'since'         => array( 'type' => 'string' ),
						'until'         => array( 'type' => 'string' ),
					),
				),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function execute( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$log    = new ChangeLogService();
		$rows   = $log->query( $input );

		return array( 'entries' => $rows );
	}
}
