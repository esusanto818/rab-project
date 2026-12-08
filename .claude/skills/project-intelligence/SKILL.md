---
name: project-intelligence
description: Build and maintain evidence-based project, route, module, file, database, and shared-asset maps before broad work.
---
# Project Intelligence

Create/maintain `docs/engineering/PROJECT_MAP.md`, `MODULE_DEPENDENCY_MAP.md`, and `DB_SCHEMA_MAP.md` only when useful and requested/authorized.

Map entry points, routes, views, JS, PHP endpoints, helpers, CSS, DB tables/views/functions/triggers, auth/RBAC checks, and cross-module flows. Every edge must cite evidence (`path:line`, schema inspection, or runtime observation) and a confidence label. Separate VERIFIED facts from inferred hypotheses. Never fabricate absent modules or columns.

Start from narrow searches and existing docs. Do not repeatedly crawl vendor bundles, generated assets, backups, or logs. Track last inspected commit/hash and files examined so unchanged areas can be reused. Refresh only affected map sections after changes.
