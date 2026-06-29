# Ability → Audit Finding Map

Maps `zanini-site/*` abilities to remediation types and example finding IDs from `001-wordpress-site-optimization`.

| Ability | MCP tool | Remediation type | Example finding IDs |
| ------- | -------- | ---------------- | ------------------- |
| `zanini-site/list-pages` | `zanini-site-list-pages` | inventory | — |
| `zanini-site/list-posts` | `zanini-site-list-posts` | inventory | — |
| `zanini-site/list-referenced-media` | `zanini-site-list-referenced-media` | inventory | — |
| `zanini-site/list-forms` | `zanini-site-list-forms` | inventory | — |
| `zanini-site/fix-mixed-content` | `zanini-site-fix-mixed-content` | api-content-update | `perf-mixed-content-69`, `perf-mixed-content-66`, `perf-mixed-content-64`, `perf-mixed-content-62`, `perf-mixed-content-23` |
| `zanini-site/update-alt-text` | `zanini-site-update-alt-text` | api-content-update | `prof-missing-alt-69`, `prof-missing-alt-66`, `prof-missing-alt-64`, `prof-missing-alt-62`, `prof-missing-alt-23`, `prof-missing-alt-21` |
| `zanini-site/fix-page-title` | `zanini-site-fix-page-title` | api-content-update | `prof-title-format-66` |
| `zanini-site/cleanup-homepage-urls` | `zanini-site-cleanup-homepage-urls` | api-content-update | `prof-raw-url-home-9` |
| `zanini-site/optimize-image` | `zanini-site-optimize-image` | api-media | `perf-oversized-69-130`, `perf-oversized-62-121`, `perf-large-media-*` |
| `zanini-site/assign-featured-image` | `zanini-site-assign-featured-image` | api-media | `prof-missing-featured-179`, `prof-missing-featured-166`, `prof-missing-featured-152`, `prof-missing-featured-148` |
| `zanini-site/convert-image-format` | `zanini-site-convert-image-format` | api-media | `perf-png-format` |
| `zanini-site/update-media-references` | `zanini-site-update-media-references` | api-media | (post-optimize reference updates) |
| `zanini-site/register-approved-findings` | `zanini-site-register-approved-findings` | governance | — |
| `zanini-site/query-change-log` | `zanini-site-query-change-log` | governance | — |

## Out of scope (no ability in v1)

| Remediation type | Reason |
| ---------------- | ------ |
| `admin-panel` | SiteGround Optimizer / Jetpack Boost settings |
| `manual` | Stale copy rewrites |
| `follow-up-feature` | Form consolidation |
