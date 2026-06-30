# Changelog

All notable changes to this project will be documented in this file.

## [2.0.0] - 2026-06-29

### Added

- v2.0 admin coverage: content lifecycle (9), media library (4), taxonomies (6), navigation (5), settings (2)
- Hybrid governance: operation tokens (`zanini_site_operation_tokens`) alongside finding/batch approval
- Governance abilities: `register-operation-token`, `introspect-capabilities`
- Jetpack Forms proxy tools (8) on `zanini-site-mcp`
- v2.1 administration abilities: plugins, theme update, users, comment moderation
- `AdminWriteGate`, `BlockMarkupValidator`, `ConflictDetector`, `SettingsAllowlist`
- Change log v2 migration (`operation_token_id`, `operation_type` columns)
- WP-CLI: `wp zanini-site matrix verify`
- Capability matrix docs and generator
- Admin settings page: operation token display/revoke

### Changed

- MCP server description updated for site administration scope
- `Registry::ability_names()` now includes native + proxy tools (~57 total)
- Remediation writes reject `operation_token` (finding/batch only)

## [1.0.1] - 2026-06-29

### Fixed

- Flattened repository layout so plugin files live at repo root (WordPress-compatible).
- Added `scripts/build-plugin-zip.sh` to produce an installable release ZIP (`zanini-site-abilities/` at zip root).

## [1.0.0] - 2026-06-29

### Added

- WordPress 6.9 Abilities API registration for 14 site-management abilities (`zanini-site/*`)
- Custom MCP server `zanini-site-mcp` at `/wp-json/zanini-site/mcp`
- Owner approval registry for audit finding and batch IDs
- Persisted change log table `{prefix}zanini_change_log`
- Inventory abilities: pages, posts, referenced media, forms
- Content remediation: mixed content, alt text, titles, homepage URL cleanup
- Media remediation: optimize, featured image, format conversion, reference updates
- Admin settings page for approving findings
- Step-by-step README setup instructions
