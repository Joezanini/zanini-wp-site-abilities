<?php
/**
 * Admin capability matrix generator and verifier.
 *
 * @package ZaniniSiteAbilities
 */

declare(strict_types=1);

namespace ZaniniSiteAbilities\Services;

use ZaniniSiteAbilities\Abilities\Registry;

final class CapabilityMatrixGenerator {

	/**
	 * @return array<int, array<string, string>>
	 */
	public function baseline_rows(): array {
		return array(
			array( 'domain' => 'Content — read', 'task' => 'List/get any status', 'target' => 'present', 'ability' => 'zanini-site/get-page' ),
			array( 'domain' => 'Content — create', 'task' => 'Create page/post', 'target' => 'present', 'ability' => 'zanini-site/create-page' ),
			array( 'domain' => 'Content — update', 'task' => 'Full block markup edit', 'target' => 'present', 'ability' => 'zanini-site/update-page' ),
			array( 'domain' => 'Content — delete', 'task' => 'Trash/restore/delete', 'target' => 'present', 'ability' => 'zanini-site/trash-content' ),
			array( 'domain' => 'Taxonomies', 'task' => 'CRUD + assign', 'target' => 'present', 'ability' => 'zanini-site/list-terms' ),
			array( 'domain' => 'Media — read', 'task' => 'Full library search', 'target' => 'present', 'ability' => 'zanini-site/search-media' ),
			array( 'domain' => 'Media — write', 'task' => 'Upload/meta/trash', 'target' => 'present', 'ability' => 'zanini-site/upload-media' ),
			array( 'domain' => 'Forms — Jetpack', 'task' => 'Full CRUD + responses', 'target' => 'present', 'ability' => 'zanini-site/jetpack-list-forms' ),
			array( 'domain' => 'Navigation', 'task' => 'Menus + items', 'target' => 'present', 'ability' => 'zanini-site/list-menus' ),
			array( 'domain' => 'Site settings', 'task' => 'Allowlisted options', 'target' => 'present', 'ability' => 'zanini-site/get-settings' ),
			array( 'domain' => 'Governance', 'task' => 'Operation tokens', 'target' => 'present', 'ability' => 'zanini-site/register-operation-token' ),
			array( 'domain' => 'Governance', 'task' => 'Introspection', 'target' => 'present', 'ability' => 'zanini-site/introspect-capabilities' ),
			array( 'domain' => 'Remediation', 'task' => 'v1 content/media fixes', 'target' => 'present', 'ability' => 'zanini-site/fix-mixed-content' ),
			array( 'domain' => 'Plugins', 'task' => 'List/toggle/update', 'target' => 'present', 'ability' => 'zanini-site/list-plugins' ),
			array( 'domain' => 'Themes', 'task' => 'Update named theme', 'target' => 'present', 'ability' => 'zanini-site/update-theme' ),
			array( 'domain' => 'Users', 'task' => 'List/manage', 'target' => 'present', 'ability' => 'zanini-site/list-users' ),
			array( 'domain' => 'Comments', 'task' => 'Moderate', 'target' => 'present', 'ability' => 'zanini-site/moderate-comment' ),
			array( 'domain' => 'Hosting & CDN', 'task' => 'SG Optimizer, DNS', 'target' => 'out-of-scope', 'ability' => '' ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function verify(): array {
		$registered = Registry::ability_names();
		$rows       = $this->baseline_rows();
		$gaps       = array();
		$present    = 0;
		$in_scope   = 0;

		foreach ( $rows as $row ) {
			if ( 'out-of-scope' === $row['target'] ) {
				continue;
			}

			++$in_scope;
			$ability = $row['ability'];
			if ( '' !== $ability && in_array( $ability, $registered, true ) ) {
				++$present;
				$row['status'] = 'present';
			} else {
				$row['status'] = 'missing';
				$gaps[]        = $row;
			}
		}

		$coverage = $in_scope > 0 ? round( $present / $in_scope, 4 ) : 0.0;

		return array(
			'coverage_pct'    => $coverage,
			'present_tasks'   => $present,
			'in_scope_tasks'  => $in_scope,
			'registered_tools'=> count( $registered ),
			'gaps'            => $gaps,
			'rows'            => $rows,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function export_json(): array {
		$verify = $this->verify();

		return array(
			'generated_at'    => gmdate( 'c' ),
			'plugin_version'  => defined( 'ZANINI_SITE_ABILITIES_VERSION' ) ? ZANINI_SITE_ABILITIES_VERSION : 'unknown',
			'coverage_pct'    => $verify['coverage_pct'],
			'gaps'            => $verify['gaps'],
			'rows'            => $verify['rows'],
		);
	}
}
