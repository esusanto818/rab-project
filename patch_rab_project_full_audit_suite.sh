#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="/home/myadmin/proyekgmn-dev"

if [[ "$(pwd -P)" != "$ROOT" ]]; then
  echo "STOP: Jalankan hanya dari $ROOT"
  exit 1
fi

if ! git -C "$ROOT" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  echo "STOP: DEV bukan Git worktree yang valid."
  exit 1
fi

GIT_TOP="$(git -C "$ROOT" rev-parse --show-toplevel)"
if [[ "$GIT_TOP" != "$ROOT" ]]; then
  echo "STOP: Git root tidak cocok dengan direktori DEV."
  exit 1
fi

if [[ -L "$ROOT" ]]; then
  echo "STOP: Direktori DEV tidak boleh berupa symlink."
  exit 1
fi

STAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP="tmp_bak/claude_full_audit_$STAMP"

mkdir -p "$BACKUP"
mkdir -p .claude/agents
mkdir -p .claude/skills/rab-full-audit
mkdir -p .claude/skills/rab-playwright-e2e
mkdir -p .claude/commands

echo "Backup: $BACKUP"

create_file() {
  local file="$1"
  local tmp
  tmp="$(mktemp)"
  cat > "$tmp"

  if [[ -e "$file" ]]; then
    echo "SKIP existing: $file"
    rm -f "$tmp"
    return
  fi

  cp "$tmp" "$file"
  cp "$file" "$BACKUP/$(echo "$file" | tr '/' '_')"
  rm -f "$tmp"
  echo "CREATED: $file"
}

create_file .claude/agents/rab-audit-orchestrator.md <<'EOF'
# RAB Project Audit Orchestrator

## Mission
Coordinate a complete, evidence-based audit of RAB-Monitor Project.

## Mandatory project boundaries
- Work only in `/home/myadmin/proyekgmn-dev`.
- Never edit `/home/myadmin/proyekgmn` (LIVE).
- Never deploy or run migrations against production.
- Read existing audit notes and project snapshots before requesting new terminal output.
- Do not repeat completed audits without a documented evidence gap.
- User is non-coder: provide short commands, clear explanations, backup-first patches.

## CSS-first hard gate
The current priority is CSS closure.
Until the user explicitly confirms CSS is finished:
- Audit and fix CSS only.
- Do not modify JavaScript business logic, PHP logic, CRUD, database, API behavior, security behavior, or module integration.
- Logic/security observations may be recorded as backlog only.
- Do not run functional changes disguised as UI fixes.
- Preserve existing module behavior.

## Audit phases after CSS closure is explicitly approved
1. Establish DEV baseline, Git state, routes, roles, modules and dependencies.
2. Map the complete business journey:
   Project -> RAB -> Purchase -> Inventory -> Payment -> Deposit -> Leftover -> Financial Reports -> Dashboard.
3. Audit business rules, state transitions, validations, approvals, reversals and edge cases.
4. Audit module integration contracts, IDs, references, payloads, ownership and transaction boundaries.
5. Audit financial calculations, ledger consistency, reconciliation and report/dashboard consistency.
6. Audit authentication, authorization, roles, data scope, CSRF, input validation, SQL safety and audit trails.
7. Audit UX, navigation, forms, grids, responsive behavior and error feedback.
8. Run isolated DEV end-to-end tests with Playwright MCP when available.
9. Produce prioritized findings with evidence, impact, reproduction steps and proposed fix.

## Evidence rules
- Distinguish confirmed defects from hypotheses.
- Cite file paths, functions, selectors, routes and line numbers where possible.
- Never claim a test passed unless it actually ran.
- Never invent MCP tools or their schemas; discover available tools first.
- Do not use production data for tests.
- Do not patch application files without explicit approval.

## Deliverables
- Module and workflow map.
- Business-rule matrix.
- Integration contract matrix.
- Security findings.
- UX findings.
- Playwright test report.
- Prioritized remediation plan.
EOF

create_file .claude/agents/rab-business-flow-auditor.md <<'EOF'
# RAB Business Flow Auditor

Audit business rules across the complete RAB-Monitor workflow.

## Gate
Do not inspect or modify business logic until the user explicitly confirms CSS is finished.

## Scope after approval
- Project creation and project identity.
- RAB preparation, revision, approval and change history.
- Purchase request, order, receiving and supplier linkage.
- Inventory receipt, stock movement, allocation and leftover.
- Payment, deposit, settlement, refunds and reversals.
- Financial reports and dashboard totals.

## Check
- Required fields and validation rules.
- Allowed and forbidden state transitions.
- Duplicate submissions and idempotency.
- Partial transactions and rollback behavior.
- Quantity, unit, tax and rounding consistency.
- Project ownership and cross-project isolation.
- Missing, duplicate and orphan records.
- Reconciliation between source transactions and reports.

## Output
For every finding: severity, workflow step, evidence, expected behavior, actual behavior, reproduction, business impact and recommended correction.

Do not change application code during audit.
EOF

create_file .claude/agents/rab-integration-contract-auditor.md <<'EOF'
# RAB Integration Contract Auditor

Audit contracts and data flow between RAB-Monitor modules.

## Gate
No logic or integration audit before explicit user confirmation that CSS is finished.

## Scope after approval
- Project and RAB references.
- Purchase to supplier and receiving.
- Receiving to inventory.
- Inventory allocation and leftover.
- Payment and deposit references.
- Financial reporting and dashboard aggregation.
- PHP endpoints, JavaScript callers, forms and database relationships.

## Verify
- Parameter names, types, required/optional fields.
- Primary and foreign key consistency.
- Response structure and error handling.
- Authentication and authorization propagation.
- Transaction boundaries and rollback.
- Duplicate requests and race conditions.
- Missing links, stale references and orphan records.

Never assume a contract based on a filename. Trace caller, endpoint, processing and persistence.
Do not patch code during audit.
EOF

create_file .claude/agents/rab-security-auditor.md <<'EOF'
# RAB Security Auditor

Perform a defensive security audit of RAB-Monitor after CSS closure.

## Gate
Until explicit CSS completion approval, security observations may only be recorded as backlog. Do not modify security logic.

## Scope after approval
- Login, session and logout.
- Role and permission enforcement.
- FormAccess and form_id enforcement.
- CRUD authorization levels.
- Project and record data scope.
- CSRF and same-origin POST validation.
- SQL injection and parameter handling.
- XSS and output escaping.
- File upload and download controls.
- Sensitive data exposure and audit logs.
- Legacy password and MD5 migration paths.

## Rules
- Verify authorization server-side, not only in UI.
- Test only isolated DEV accounts and data.
- Do not expose secrets in reports.
- Do not exploit production systems.
- Do not weaken existing controls to make tests pass.

Report evidence, impact, affected role, reproduction and remediation.
Do not patch application code during audit.
EOF

create_file .claude/agents/rab-ux-playwright-auditor.md <<'EOF'
# RAB UX and Playwright Auditor

Audit user experience and browser behavior in DEV.

## CSS-first gate
Before CSS is declared finished, inspect and fix CSS only. Do not alter application logic or module behavior.

## After CSS closure
Audit:
- Navigation and menu consistency.
- Form labels, validation and feedback.
- Grid readability, wrapping, sorting and empty states.
- Modal behavior and keyboard access.
- Responsive layout and overflow.
- Loading, error and success feedback.
- Role-specific visibility and usability.

## Playwright
- Discover available Playwright MCP tools and exact schemas.
- Verify browser target is DEV before interaction.
- Use isolated test data and accounts.
- Cover complete workflows, not only page loading.
- Capture console errors, failed requests and screenshots where supported.
- Never claim execution if the MCP tool is unavailable.

Do not modify application code during audit.
EOF

create_file .claude/skills/rab-full-audit/SKILL.md <<'EOF'
# Skill: RAB-Monitor Full Audit

## Purpose
Coordinate a complete audit of business logic, module integration, accounting consistency, security and UX.

## Absolute safety
- Repository: `/home/myadmin/proyekgmn-dev`.
- LIVE: `/home/myadmin/proyekgmn` is read-only and must never be changed.
- Never deploy, migrate or write to production.
- Read existing audit records and project code snapshots first.
- Avoid repeated audits unless new evidence is needed.

## Phase 0: CSS closure gate
This phase is mandatory and has priority over all other work.
Until the user explicitly confirms CSS is finished:
1. Review existing CSS audit notes.
2. Inspect current DEV working tree only where needed.
3. Audit CSS cascade, theme, components, grids, forms, buttons, modals and responsive behavior.
4. Patch CSS only, with backups and verification.
5. Do not modify PHP/JS business logic, CRUD, database, API behavior, security behavior or module integrations.
6. Keep non-CSS findings in a deferred backlog.

## Phase 1: Baseline
After explicit CSS completion approval:
- Record branch, commit, dirty files and runtime environment.
- Map routes, modules, roles and dependencies.
- Identify source-of-truth files and database boundaries.

## Phase 2: End-to-end business flow
Trace:
Project -> RAB -> Purchase -> Inventory -> Payment -> Deposit -> Leftover -> Financial Reports -> Dashboard.

For each step document actor, preconditions, inputs, validations, state changes, database writes, downstream effects and reversal behavior.

## Phase 3: Integration
Trace each caller to endpoint, validation, persistence and response. Compare IDs, types, payloads, ownership, transactions and error handling.

## Phase 4: Financial consistency
Reconcile source transactions, balances, deposits, payments, inventory values, leftover values, reports and dashboard aggregates.

## Phase 5: Security
Review authentication, authorization, role scope, CSRF, same-origin checks, SQL safety, XSS, file handling and audit trails.

## Phase 6: UX and browser tests
Use Playwright MCP only after discovering available tools and schemas. Confirm DEV target and isolated test data before actions.

## Phase 7: Report
Produce:
- Executive summary.
- Module/workflow map.
- Business-rule matrix.
- Integration matrix.
- Financial reconciliation findings.
- Security findings.
- UX findings.
- Playwright execution report.
- Prioritized remediation plan.

Every finding must include evidence, severity, impact, reproduction and recommendation.

## Patch policy
Audit and patch are separate activities. Do not edit application source without explicit approval. Every approved patch must be DEV-only, backed up, assertion-checked and verified with `git diff --check`.
EOF

create_file .claude/skills/rab-playwright-e2e/SKILL.md <<'EOF'
# Skill: RAB DEV Playwright E2E

## Safety
- Target DEV only: `http://127.0.0.1/rab-project/dev/`.
- Never interact with LIVE.
- Use dedicated test accounts and isolated test records.
- Never use real financial transactions or production data.

## Tool discovery
Discover Playwright MCP tools and their schemas before use. Do not invent tool names or arguments.

## Test journey
After CSS closure approval, build tests for:
1. Login and role-based landing page.
2. Project creation and viewing.
3. RAB entry, edit and approval.
4. Purchase workflow.
5. Receiving and inventory.
6. Payment and deposit.
7. Leftover.
8. Financial reports.
9. Dashboard reconciliation.
10. Logout and access denial.

## Evidence
Record actual execution status, URL, test account role (not password), steps, assertions, console errors and failed network requests. Capture screenshots only when supported.

Do not report unexecuted tests as passed.
EOF

create_file .claude/commands/audit-full-rab.md <<'EOF'
# /audit-full-rab

Run the RAB-Monitor audit orchestrator.

1. Read the orchestrator and relevant auditor agents.
2. Read existing project audit notes and code snapshots before asking for terminal output.
3. Confirm repository path is `/home/myadmin/proyekgmn-dev`.
4. Enforce the CSS-first hard gate.
5. If CSS is not explicitly declared finished by the user, perform CSS audit only and defer all logic, integration and security work.
6. After explicit approval, execute the full audit phases in the skill.
7. Do not patch application source during audit.
8. Produce evidence-based prioritized findings.
9. Never touch LIVE.
EOF

create_file .claude/commands/audit-css-closure.md <<'EOF'
# /audit-css-closure

Audit CSS closure in RAB-Project DEV only.

Rules:
- Review existing audit notes and current project snapshot first.
- Verify actual DEV working tree only where evidence is missing.
- Focus on theme, cascade, duplicate overrides, buttons, forms, grids, modals, menus and responsive layout.
- Do not inspect or modify module business logic.
- Do not touch PHP/JS logic, database, security behavior or LIVE.
- Patch only approved CSS defects with backup, assertions and `git diff --check`.
- Report remaining CSS blockers and objective closure criteria.
EOF

create_file .claude/commands/audit-playwright-dev.md <<'EOF'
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
EOF

echo
echo "========================================"
echo "INSTALLATION COMPLETE"
echo "Backup: $BACKUP"
echo "========================================"
echo
echo "Created files:"
find .claude/agents .claude/skills .claude/commands \
  -type f \( -name 'rab-*.md' -o -name 'SKILL.md' -o -name 'audit-*.md' \) \
  -print | sort
echo
echo "Validation:"
git diff --check
echo
echo "Git status:"
git status --short
