<?php
/**
 * Admin settings for approved audit findings.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Admin;

use ZaniniSiteAbilities\Services\ApprovalRegistry;

final class SettingsPage {

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_init', array( self::class, 'handle_form' ) );
	}

	public static function add_menu(): void {
		add_options_page(
			__( 'Zanini Site Abilities', 'zanini-site-abilities' ),
			__( 'Zanini Site Abilities', 'zanini-site-abilities' ),
			'manage_options',
			'zanini-site-abilities',
			array( self::class, 'render' )
		);
	}

	public static function handle_form(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( empty( $_POST['zanini_site_abilities_action'] ) ) {
			return;
		}

		check_admin_referer( 'zanini_site_abilities_settings' );

		$registry = new ApprovalRegistry();
		$action   = sanitize_text_field( wp_unslash( (string) $_POST['zanini_site_abilities_action'] ) );

		if ( 'add' === $action ) {
			$finding_id = sanitize_text_field( wp_unslash( (string) ( $_POST['finding_id'] ?? '' ) ) );
			if ( $finding_id !== '' ) {
				$registry->register(
					array(
						'reference_type' => 'finding',
						'reference_id'   => $finding_id,
						'finding_ids'    => array( $finding_id ),
						'approved_at'    => gmdate( 'c' ),
						'approved_by'    => get_current_user_id(),
					)
				);
			}
		}

		if ( 'revoke' === $action ) {
			$reference_id = sanitize_text_field( wp_unslash( (string) ( $_POST['reference_id'] ?? '' ) ) );
			if ( $reference_id !== '' ) {
				$registry->revoke( $reference_id );
			}
		}

		if ( 'revoke_token' === $action ) {
			$token_id = sanitize_text_field( wp_unslash( (string) ( $_POST['token_id'] ?? '' ) ) );
			if ( $token_id !== '' ) {
				$registry->revoke_operation_token( $token_id );
			}
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$registry   = new ApprovalRegistry();
		$references = $registry->all();
		$tokens     = $registry->all_tokens();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Zanini Site Abilities', 'zanini-site-abilities' ); ?></h1>
			<p><?php esc_html_e( 'Approve audit finding IDs from the site optimization audit before agents can run write remediations.', 'zanini-site-abilities' ); ?></p>

			<h2><?php esc_html_e( 'Add Approved Finding', 'zanini-site-abilities' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'zanini_site_abilities_settings' ); ?>
				<input type="hidden" name="zanini_site_abilities_action" value="add" />
				<table class="form-table">
					<tr>
						<th><label for="finding_id"><?php esc_html_e( 'Finding ID', 'zanini-site-abilities' ); ?></label></th>
						<td><input name="finding_id" id="finding_id" type="text" class="regular-text" placeholder="perf-mixed-content-69" /></td>
					</tr>
				</table>
				<?php submit_button( __( 'Approve Finding', 'zanini-site-abilities' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Approved References', 'zanini-site-abilities' ); ?></h2>
			<table class="widefat">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Reference ID', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Type', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Finding IDs', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'zanini-site-abilities' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $references ) ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No approved findings yet.', 'zanini-site-abilities' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $references as $reference ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $reference['reference_id'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $reference['reference_type'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( implode( ', ', (array) ( $reference['finding_ids'] ?? array() ) ) ); ?></td>
							<td>
								<form method="post" style="display:inline;">
									<?php wp_nonce_field( 'zanini_site_abilities_settings' ); ?>
									<input type="hidden" name="zanini_site_abilities_action" value="revoke" />
									<input type="hidden" name="reference_id" value="<?php echo esc_attr( (string) ( $reference['reference_id'] ?? '' ) ); ?>" />
									<?php submit_button( __( 'Revoke', 'zanini-site-abilities' ), 'delete small', 'submit', false ); ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Operation Tokens', 'zanini-site-abilities' ); ?></h2>
			<p><?php esc_html_e( 'Single-use tokens for admin write abilities. Revoke unused tokens here.', 'zanini-site-abilities' ); ?></p>
			<table class="widefat">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Token ID', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Scope', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Expires', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Used', 'zanini-site-abilities' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'zanini-site-abilities' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $tokens ) ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No operation tokens issued.', 'zanini-site-abilities' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $tokens as $token ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $token['token_id'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $token['scope'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $token['expires_at'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $token['used_at'] ?? '—' ) ); ?></td>
							<td>
								<?php if ( empty( $token['used_at'] ) ) : ?>
								<form method="post" style="display:inline;">
									<?php wp_nonce_field( 'zanini_site_abilities_settings' ); ?>
									<input type="hidden" name="zanini_site_abilities_action" value="revoke_token" />
									<input type="hidden" name="token_id" value="<?php echo esc_attr( (string) ( $token['token_id'] ?? '' ) ); ?>" />
									<?php submit_button( __( 'Revoke', 'zanini-site-abilities' ), 'delete small', 'submit', false ); ?>
								</form>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
