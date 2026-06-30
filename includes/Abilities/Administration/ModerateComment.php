<?php
/**
 * Administration v2.1: moderate comment.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Abilities\Administration;

use ZaniniSiteAbilities\Abilities\AdminWriteAbilityHelper;
use ZaniniSiteAbilities\Abilities\AbilityRegistrar;
use ZaniniSiteAbilities\Services\AdminWriteGate;

final class ModerateComment {

	public const NAME = 'zanini-site/moderate-comment';

	public static function register(): void {
		$props = AdminWriteAbilityHelper::approval_schema_properties();
		$props['comment_id'] = array( 'type' => 'integer' );
		$props['status']     = array( 'type' => 'string', 'enum' => array( 'approve', 'hold', 'spam', 'trash' ) );

		AbilityRegistrar::register(
			self::NAME,
			array(
				'label'               => __( 'Moderate Comment', 'zanini-site-abilities' ),
				'description'         => __( 'Approve, hold, spam, or trash a comment.', 'zanini-site-abilities' ),
				'category'            => 'administration',
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => array( 'comment_id', 'status' ) ),
				'execute_callback'    => array( self::class, 'execute' ),
				'permission_callback' => static fn(): bool => current_user_can( 'moderate_comments' ),
				'meta'                => array( 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute( $input ) {
		$input = is_array( $input ) ? $input : array();
		$gate  = new AdminWriteGate();
		$check = $gate->validate( $input, 'moderate_comments', self::NAME );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$comment = get_comment( (int) ( $input['comment_id'] ?? 0 ) );
		if ( ! $comment ) {
			return new \WP_Error( 'not_found', __( 'Comment not found.', 'zanini-site-abilities' ), array( 'status' => 404 ) );
		}

		$status  = (string) ( $input['status'] ?? '' );
		$before  = (string) $comment->comment_approved;
		$dry_run = $gate->is_dry_run( $input );

		if ( ! $dry_run ) {
			switch ( $status ) {
				case 'approve':
					wp_set_comment_status( (int) $comment->comment_ID, 'approve' );
					break;
				case 'hold':
					wp_set_comment_status( (int) $comment->comment_ID, 'hold' );
					break;
				case 'spam':
					wp_spam_comment( (int) $comment->comment_ID );
					break;
				case 'trash':
					wp_trash_comment( (int) $comment->comment_ID );
					break;
			}
		}

		return AdminWriteAbilityHelper::finalize( self::NAME, $input, 'comment', (int) $comment->comment_ID, $before, $status, array(), true );
	}
}
