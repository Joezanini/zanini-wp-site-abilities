# Changelog

All notable changes to this project will be documented in this file.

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
