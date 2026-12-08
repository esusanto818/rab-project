---
name: engineering-state
description: Persist concise engineering task state, audit progress, approvals, decisions, and verification evidence across Claude Code sessions.
---
# Engineering State

Use `docs/engineering/ENGINEERING_STATE.md`, `DECISION_LOG.md`, and task-specific audit registers when persistence is needed. Record task ID, date, mode, environment evidence, scope, approved finding IDs, files examined/changed, backups, tests, statuses, blockers, and exact next step. Never store secrets, credentials, personal data, or large source dumps. Update only after a real state transition. Do not mark COMPLETED/VERIFIED without test evidence. Read prior state before repeating work. Keep one active task record per coherent workstream and archive closed work rather than endlessly appending duplicate findings.
