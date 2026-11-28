---
name: erp-business-invariants
description: Enforce ERP workflow, status transition, authorization, audit trail, and data integrity invariants when adding or repairing backend endpoints and transactional modules in rab-project. Use when designing or fixing *CRD.php endpoints, approval/inspection/progress workflows, or SQL/transaction logic.
---

# ERP Business Invariants

## Contract & Authorization Alignment
- Keep `task` names, `GET`/`POST` parameter names, JSON response keys, and status enums (`DRAFT`, `APPROVED`, `REJECTED`, `CANCELLED` or domain-specific statuses) consistent across `php-crud/*CRD.php`, `js/*.js`, and `views/*.php`.
- Update all callers across the workspace in the same change whenever a `task` or parameter changes.
- Enforce session checks (`$_SESSION['user_id']`), per-task `$_SESSION['FormAccess']` thresholds (read vs draft/submit vs edit/verify/approve), and `POST` method checks on mutating actions.

## PHP 7.4, SQL & Transaction Invariants
- Target PHP 7.4 compatibility; never use PHP 8+-only functions or syntax.
- Use parameterized queries (`PDO` `prepare/execute` or `pg_query_params`) with explicit validation; avoid raw user-input SQL string concatenation.
- Wrap header-detail changes, status transitions, and balance/quantity/progress updates inside `BEGIN ... COMMIT / ROLLBACK` with `FOR UPDATE` row locks.
- Enforce cumulative quantity/percentage caps, prevent unauthorized self-approval where disallowed, require remarks on rejection/cancellation, preserve audit snapshots/history without ad-hoc mutation of past records, and return clean JSON `{success, message, data}` without leaking raw SQL or stack traces.
