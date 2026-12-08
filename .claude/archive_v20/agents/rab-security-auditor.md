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
