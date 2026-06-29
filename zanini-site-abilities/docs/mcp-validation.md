# MCP Validation Checklist

Use after deploying the plugin to verify User Story 4 acceptance criteria.

## Endpoint

- [ ] `GET https://{site}/wp-json/zanini-site/mcp` returns **200** or **401** (not **404**)
- [ ] MCP Adapter plugin is active

## tools/list

- [ ] Response includes exactly **14** `zanini-site-*` tools
- [ ] Each tool has `name`, `description`, and `inputSchema`
- [ ] Tool names use hyphenated form (e.g. `zanini-site-fix-mixed-content`)

## Read invocation

- [ ] `zanini-site-list-pages` returns 9 pages on zaninisoftware.com
- [ ] No approval reference required for read tools

## Write invocation

- [ ] Write without `finding_id`/`batch_id` returns `approval_required`
- [ ] Write with unapproved finding returns `approval_required`
- [ ] `dry_run: true` does not mutate post content
- [ ] Successful write creates row in `{prefix}zanini_change_log`
- [ ] `zanini-site-query-change-log` returns the entry by `finding_id`

## Coexistence

- [ ] Default MCP server still available for Jetpack Forms (if configured)
- [ ] Custom server documented in README Step 5
