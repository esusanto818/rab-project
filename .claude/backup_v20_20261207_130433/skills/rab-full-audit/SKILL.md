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
