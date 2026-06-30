# MCP Connection Guide

Operator documentation for connecting Cursor (and similar MCP clients) to Zanini-managed WordPress sites.

## Overview

- **Zanini Site Abilities v2.0.1+** exposes all `zanini-site/*` abilities by default on both transport paths.
- WooCommerce sites may use the MCP Adapter for `woocommerce/*` abilities alongside Zanini abilities.
- Application Password authentication is required for remote URL-based MCP.

## Transport Comparison

| Aspect | Direct (`/zanini-site/mcp`) | Adapter (`/mcp/mcp-adapter-default-server`) |
| ------ | --------------------------- | --------------------------------------------- |
| Tool discovery | Named tools in `tools/list` | Meta-tools + `discover-abilities` |
| Best for | Full Zanini catalog as direct tools | WooCommerce + unified meta-tool execution |
| Requires `mcp.public` | No (explicit tool list) | **Yes** (v2.0.1 sets by default) |
| Cursor server type | URL + Basic auth headers | URL + Basic auth headers |

## When to Prefer Each Pattern

| Use direct transport when… | Use adapter transport when… |
| -------------------------- | --------------------------- |
| You want ~57 named tools in `tools/list` | You need WooCommerce meta-tools on the default server |
| You follow the zaninisoftware.com single-server pattern | You already use `wordpress-http-custom` for WooCommerce |
| mcp-adapter is ≥ 0.5.0 and direct handshake succeeds | You prefer `execute-ability` with ability names |

WooCommerce sites often configure **both** servers (dual config below).

## Cursor Configuration

### Direct transport

```json
{
  "mcpServers": {
    "wordpress-zanini-site": {
      "url": "https://example.com/wp-json/zanini-site/mcp",
      "headers": {
        "Authorization": "Basic BASE64_USER_APP_PASSWORD"
      }
    }
  }
}
```

### Adapter transport

```json
{
  "mcpServers": {
    "wordpress-http-custom": {
      "url": "https://example.com/wp-json/mcp/mcp-adapter-default-server",
      "headers": {
        "Authorization": "Basic BASE64_USER_APP_PASSWORD"
      }
    }
  }
}
```

### Dual configuration (WooCommerce sites)

```json
{
  "mcpServers": {
    "wordpress-zanini-site": {
      "url": "https://example.com/wp-json/zanini-site/mcp",
      "headers": { "Authorization": "Basic …" }
    },
    "wordpress-http-custom": {
      "url": "https://example.com/wp-json/mcp/mcp-adapter-default-server",
      "headers": { "Authorization": "Basic …" }
    }
  }
}
```

## Prerequisites

| Requirement | Minimum |
| ----------- | ------- |
| WordPress | 6.9+ |
| MCP Adapter | 0.5.0+ |
| Zanini Site Abilities | 2.0.1+ |
| Credentials | Application Password (Basic auth) |

Checklist:

- [ ] WordPress 6.9+
- [ ] MCP Adapter active (≥ 0.5.0)
- [ ] Zanini Site Abilities v2.0.1+
- [ ] Application Password for MCP user
- [ ] Permalinks flushed (Settings → Permalinks → Save)

## Default Exposure & Restrictions

All `zanini-site/*` abilities are MCP-public by default in v2.0.1. A wp-admin exposure UI is planned for a future release.

Restrict via filter hook in a must-use plugin or theme `functions.php`:

```php
add_filter( 'zanini_site_mcp_exposure', function ( $public, $ability_name, $args ) {
    if ( str_contains( $ability_name, 'delete-' ) ) {
        return false;
    }
    return $public;
}, 10, 3 );
```

Restrictions apply to **both** adapter discovery and the direct server tool list.

## Troubleshooting

| Symptom | Likely cause | Action |
| ------- | ------------ | ------ |
| `mcp.public!=true` on execute | Plugin < v2.0.1 | Upgrade Zanini Site Abilities |
| SSE streaming not implemented | mcp-adapter GET handler / version skew | Upgrade mcp-adapter; see [transport-diagnostic.md](./transport-diagnostic.md) |
| 0 tools on direct connect | Transport or registration failure | Verify plugin active; check MCP logs |
| Only WooCommerce in discover | Zanini meta missing | Upgrade to v2.0.1 |
| 404 on `/zanini-site/mcp` | Plugin inactive or permalinks | Activate plugin; flush permalinks |

## Site Divergence Investigation

When direct transport works on one site but not another, record:

- Site URLs compared
- Plugin version label + git tag
- mcp-adapter version
- POST initialize result
- GET SSE result
- Registered vs discovered ability counts
- Root cause and resolution

See [transport-diagnostic.md](./transport-diagnostic.md) for a worked example (livingwatershop.net vs zaninisoftware.com).
