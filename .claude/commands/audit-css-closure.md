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
