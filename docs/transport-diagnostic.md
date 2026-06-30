# Transport Diagnostic: livingwatershop.net vs zaninisoftware.com

**Feature**: `007-livingwater-mcp-parity`  
**Updated**: 2026-06-29  
**Plugin fix**: v2.0.1 (`meta.mcp.public` on all `zanini-site/*` abilities)

## Investigation Summary

| Site | Plugin label | Direct URL HTTP (unauth) | Adapter discover (pre-2.0.1) |
| ---- | ------------ | ------------------------ | ------------------------------ |
| zaninisoftware.com | 2.0.0 | 401 (route exists) | N/A (primary: direct MCP) |
| livingwatershop.net | 2.0.0 | 401 (route exists) | WooCommerce only (8 abilities); **0** `zanini-site/*` |

## Root Causes

### Blocker 1 — Adapter: `mcp.public` not set (P1)

**Symptom**: `mcp-adapter/execute-ability` returns `Permission denied: Ability "zanini-site/list-plugins" is not exposed via MCP (mcp.public!=true)`.

**Cause**: Zanini Site Abilities v2.0.0 registers abilities without `meta.mcp.public => true`. WooCommerce abilities set this flag; Zanini abilities do not.

**Resolution (v2.0.1)**: `AbilityRegistrar` merges `McpMeta::defaults()` on every registration; `meta.mcp.public` defaults to `true` for all `zanini-site/*` abilities. Filter hook `zanini_site_mcp_exposure` allows opt-out.

### Blocker 2 — Direct: SSE streaming not implemented (P2)

**Symptom**: Authenticated probe returns JSON-RPC error `"Internal error: SSE streaming not yet implemented"`. Cursor connects but discovers 0 tools.

**Cause**: WordPress MCP Adapter `HttpTransport` GET handler (`handle_sse_request`) is not implemented on the affected mcp-adapter build. Cursor remote MCP clients may initiate Streamable HTTP with GET per MCP 2025-06-18 spec.

**Likely environment factor**: zaninisoftware.com works with direct transport (~57 tools) while livingwatershop.net fails despite same plugin version label — indicates **mcp-adapter version/build skew** or different client handshake path, not Zanini ability registration alone.

**Resolution**:

1. Upgrade **mcp-adapter** on livingwatershop.net to ≥ **0.5.0** (verify latest release with streamable HTTP support).
2. Deploy **zanini-site-abilities v2.0.1** (ensures synchronized `$tools` list via `Registry::mcp_public_ability_names()`).
3. Re-test POST `initialize` and GET SSE probes after upgrade (see probes below).

## Probe Commands

```bash
# Route exists (expect 401 without auth, not 404)
curl -s -o /dev/null -w "%{http_code}" "https://livingwatershop.net/wp-json/zanini-site/mcp"

# Registered abilities (authenticated)
curl -s -H "Authorization: Basic $AUTH" \
  "https://livingwatershop.net/wp-json/wp-abilities/v1/abilities" \
  | jq '[.[] | select(.name | startswith("zanini-site/"))] | length'

# POST initialize (authenticated) — replace body with valid JSON-RPC initialize
curl -s -X POST -H "Authorization: Basic $AUTH" \
  -H "Content-Type: application/json" \
  -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"curl","version":"1.0"}}}' \
  "https://livingwatershop.net/wp-json/zanini-site/mcp"

# GET SSE (document status)
curl -s -X GET -H "Authorization: Basic $AUTH" \
  -H "Accept: text/event-stream" \
  "https://livingwatershop.net/wp-json/zanini-site/mcp"
```

## Acceptance Results (post v2.0.1 deploy)

| Check | Target | Result | Date |
| ----- | ------ | ------ | ---- |
| Adapter `zanini-site/*` count | = registered count | _Pending deploy_ | |
| Adapter execute `list-pages` | Success | _Pending deploy_ | |
| Direct `tools/list` namespace | Full coverage | _Pending deploy + mcp-adapter upgrade_ | |
| Direct execute `list-pages` | Success | _Pending deploy_ | |

## mcp-adapter Version Pin

Minimum recommended: **0.5.0** (`Plugin::MIN_MCP_ADAPTER_VERSION`). Record installed version on each site after deploy:

- livingwatershop.net: _TBD_
- zaninisoftware.com: _TBD_
