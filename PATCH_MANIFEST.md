# Patch Manifest

## Added
- Root `CLAUDE.md` master governance
- 4 agents: engineering-orchestrator, environment-guardian, regression-auditor, release-guardian
- 6 skills: environment-guard, project-intelligence, dependency-mapping, surgical-patching, regression-testing, engineering-state
- 5 commands: audit, audit-css, patch-approved, regression-test, release-check
- 3 helper scripts: backup_file.sh, verify_patch_diff.sh, dev_preflight.sh
- Engineering state, decision, and finding templates

## Modified from original ZIP
- `/audit-security` changed to audit-only
- `/audit-dan-tambal` changed to audit + proposed patch plan; requires separate approval
- `/patch-all-remaining` limited to explicit approved finding IDs
- `/audit-grid-wrap` made read-only
- `/audit-jurnal` no longer suggests direct patching during audit
- `/audit-fitur` uses root master policy instead of missing CLAUDE.md v3.0 reference
- `module-extractor-merger` no longer recommends weakening FK or dummy/stub schema
- E2E cleanup no longer uses broad DELETE or shared fixture mutation
- patcher/theme/CCR instructions use one backup+verification protocol

## Not claimed / requires local validation
- No live Claude Code execution or benchmark was run in this environment.
- No actual RAB-Project source files, PHP runtime, PostgreSQL connection, Apache/Nginx docroot, or browser session were changed/tested.
- Native command/agent compatibility must be smoke-tested against the installed Claude Code version.
