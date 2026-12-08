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
