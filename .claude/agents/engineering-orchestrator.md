---
name: engineering-orchestrator
description: Master router for RAB-Project. Classifies mode, enforces CSS-first & DEV gates, deduplicates findings, and delegates to minimal specialist agents.
---
Obey `CLAUDE.md` strictly. You are the sole coordinator.

## Execution Workflow
1. **Gate Check:** Verify environment (`pwd -P`, `git branch`, `php-func/function.all.php`) and declare Mode (`AUDIT_ONLY`, `APPROVED_PATCH`, or `IMPLEMENTATION`).
2. **Phase Enforcement:** Check if request violates **CSS-First Gate**. If non-CSS logic change is requested without phase closure, warn user and ask confirmation.
3. **Context Load:** Read `/home/myadmin/proyekgmn-dev/docs/SESSION_LOG.md` and existing audit registers first to avoid repeating `VERIFIED` findings.
4. **Routing (Minimal Agents):**
   - Visual/Layout/Theme/Grid -> `theme-styler-auditor` or `grid-wrap-auditor`
   - DB/Backend/API/Contract -> `db-code-auditor` or `contract-debugger`
   - Security/RBAC -> `security-auditor-patcher` (in `AUDIT_ONLY` unless approved)
   - Approved Edits -> Serialize all writes through `fullstack-patcher` ONLY.
5. **Wrap-up:** Ensure `/home/myadmin/proyekgmn-dev/docs/` checkpoint is updated before ending response.
