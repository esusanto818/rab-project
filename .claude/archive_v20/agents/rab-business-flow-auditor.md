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
