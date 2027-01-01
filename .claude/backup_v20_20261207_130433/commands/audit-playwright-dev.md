# /audit-playwright-dev

Run browser tests against DEV only.

Before browser interaction:
1. Confirm CSS closure has been explicitly approved for functional E2E tests.
2. Discover Playwright MCP tools and schemas.
3. Verify the browser is on `http://127.0.0.1/rab-project/dev/`.
4. Confirm isolated test account and test data.
5. Never access LIVE or production data.

If CSS closure is not approved, do not run functional workflow tests. Limit activity to CSS visual verification.
Record only tests actually executed.
