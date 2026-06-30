# Zanini Site Abilities

WordPress plugin that registers site-management **abilities** (WordPress 6.9 [Abilities API](https://make.wordpress.org/core/2025/11/10/abilities-api-in-wordpress-6-9/)) and exposes them as MCP tools for AI agents to administer zaninisoftware.com and remediate audit findings.

**v2.0.1** fixes MCP Adapter exposure (`meta.mcp.public` on all `zanini-site/*` abilities) and documents direct vs adapter transport parity for multi-site deployments (e.g. livingwatershop.net + WooCommerce).

**v2.0** adds content lifecycle, media library, taxonomies, navigation, allowlisted settings, operation tokens, Jetpack Forms proxies, and administration tools (~57 MCP tools on `zanini-site-mcp`).

## Prerequisites

- WordPress **6.9+** (Abilities API in core)
- PHP **8.1+**
- [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin **≥ 0.5.0** installed and active
- WordPress **Application Password** for the agent user (`edit_posts`, `upload_files`, `manage_options` as needed)
- Audit baseline from site optimization feature (`audit-findings.json`)

See [docs/mcp-connection-guide.md](docs/mcp-connection-guide.md) for direct vs adapter Cursor configuration (WooCommerce sites). Acceptance procedures: [specs quickstart](https://github.com/Joezanini/zaninisoftware_website/blob/main/specs/007-livingwater-mcp-parity/quickstart.md).

## Table of Contents

- [Setup Steps](#setup-steps)
- [MCP Tools](#mcp-tools)
- [Troubleshooting](#troubleshooting)
- [Development](#development)

## Setup Steps

Follow these steps in order. Each step should take about 1–2 minutes.

### Step 1: Install the MCP Adapter plugin

1. Download or clone [WordPress/mcp-adapter](https://github.com/WordPress/mcp-adapter).
2. Copy the plugin folder to `wp-content/plugins/` on your WordPress site.
3. In **WordPress Admin → Plugins**, activate **MCP Adapter**.

### Step 2: Install this plugin

**Option A — Upload in WordPress Admin (recommended)**

1. Open [Releases](https://github.com/Joezanini/zanini-wp-site-abilities/releases) and download **`zanini-site-abilities-X.Y.Z.zip`** (the release asset, not "Source code").
2. In **WordPress Admin → Plugins → Add New → Upload Plugin**, choose that ZIP and click **Install Now**.

Do **not** upload GitHub's auto-generated "Source code" archive — it uses a nested folder layout WordPress cannot install.

**Option B — Git clone**

```bash
cd /path/to/wordpress/wp-content/plugins
git clone https://github.com/Joezanini/zanini-wp-site-abilities.git zanini-site-abilities
```

### Step 3: Activate Zanini Site Abilities

1. Open **WordPress Admin → Plugins**.
2. Find **Zanini Site Abilities** and click **Activate**.
3. If activation fails, confirm WordPress is **6.9+** and MCP Adapter is active.

### Step 4: Create an Application Password

1. Go to **Users → Profile** (or your admin user profile).
2. Scroll to **Application Passwords**.
3. Enter a name (e.g. `cursor-mcp`) and click **Add New Application Password**.
4. Copy the generated password — you will not see it again.

The user needs at least `read` for inventory tools and `edit_posts` / `upload_files` / `manage_options` for write tools.

### Step 5: Configure Cursor MCP

**Direct transport** (full `tools/list` on `zanini-site-mcp`):

```json
{
  "mcpServers": {
    "wordpress-zanini-site": {
      "url": "https://YOUR-SITE.com/wp-json/zanini-site/mcp",
      "headers": {
        "Authorization": "Basic BASE64_ENCODED_USER_AND_APP_PASSWORD"
      }
    }
  }
}
```

**Adapter transport** (WooCommerce + `discover-abilities` meta-tools; requires v2.0.1+ for `zanini-site/*`):

```json
{
  "mcpServers": {
    "wordpress-http-custom": {
      "url": "https://YOUR-SITE.com/wp-json/mcp/mcp-adapter-default-server",
      "headers": {
        "Authorization": "Basic BASE64_ENCODED_USER_AND_APP_PASSWORD"
      }
    }
  }
}
```

WooCommerce sites may configure **both** servers. See [docs/mcp-connection-guide.md](docs/mcp-connection-guide.md).

### Step 6: Approve writes (findings or operation tokens)

Before any **write** tool runs, the site owner must provide approval:

- **v1 remediation**: `finding_id` or `batch_id` (approved in admin UI or via MCP)
- **v2 admin writes**: exactly one of `finding_id`, `batch_id`, or `operation_token`

**Option A — Admin UI (findings)**

1. Go to **Settings → Zanini Site Abilities**.
2. Enter a finding ID (e.g. `perf-mixed-content-69`).
3. Click **Approve Finding**.

Revoke unused **operation tokens** from the same settings page.

**Option B — MCP tools**

- `zanini-site-register-approved-findings` — audit finding/batch IDs
- `zanini-site-register-operation-token` — single-use admin write tokens

### Step 7: Verify tools and run a dry-run

1. Restart Cursor (or reload MCP servers).
2. Confirm `tools/list` includes v2 tools (e.g. `zanini-site-create-post`, `zanini-site-jetpack-list-forms`).
3. Invoke `zanini-site-list-pages` — expect published pages on zaninisoftware.com.
4. Invoke `zanini-site-fix-mixed-content` with `"dry_run": true`, an approved `finding_id`, and `page_id: 69`.
5. Check the response for planned HTTP→HTTPS changes without live edits.

### Step 8: Verify capability matrix (optional)

```bash
wp zanini-site matrix verify --format=json
```

See [docs/admin-capability-matrix.md](docs/admin-capability-matrix.md).

## MCP Tools

v2 exposes ~57 tools on `zanini-site-mcp` (14 v1 remediation + v2 admin + 8 Jetpack proxies). Highlights:

| Category | Example tools |
| -------- | ------------- |
| Inventory / remediation (v1) | `zanini-site-list-pages`, `zanini-site-fix-mixed-content` |
| Content lifecycle | `zanini-site-get-page`, `zanini-site-create-post`, `zanini-site-update-page` |
| Media library | `zanini-site-search-media`, `zanini-site-upload-media` |
| Taxonomies / navigation | `zanini-site-list-terms`, `zanini-site-manage-menu-items` |
| Settings | `zanini-site-get-settings`, `zanini-site-update-settings` |
| Governance | `zanini-site-register-operation-token`, `zanini-site-introspect-capabilities` |
| Jetpack proxy | `zanini-site-jetpack-list-forms`, `zanini-site-jetpack-get-responses` |
| Administration (v2.1) | `zanini-site-list-plugins`, `zanini-site-moderate-comment` |

Full contract: [ability-registry-v2](https://github.com/Joezanini/zaninisoftware_website/blob/main/specs/005-mcp-admin-coverage/contracts/ability-registry-v2.md) (specs repo).

See [docs/ability-audit-map.md](docs/ability-audit-map.md) for audit finding traceability.

## Troubleshooting

| Symptom | What to check |
| ------- | ------------- |
| MCP endpoint returns **404** | Plugin and MCP Adapter active; visit **Settings → Permalinks** and save |
| **`approval_required`** on writes | Finding ID approved in **Settings → Zanini Site Abilities** |
| **`permission_denied`** | Application Password user has required capability |
| Abilities missing | WordPress version is **6.9+** |
| **`mcp.public!=true`** on adapter execute | Upgrade to **v2.0.1+** (sets `meta.mcp.public` on all abilities) |
| **SSE streaming not implemented** (direct URL) | Upgrade mcp-adapter ≥ 0.5.0; see [docs/transport-diagnostic.md](docs/transport-diagnostic.md) |
| Only WooCommerce in adapter discover | Upgrade Zanini Site Abilities to **v2.0.1+** |

## Development

```bash
cd zanini-site-abilities
composer install
composer test
```

Optional: `composer install` generates `vendor/autoload.php`. Without Composer, the plugin falls back to `includes/autoload.php`.

## License

GPL-2.0-or-later
