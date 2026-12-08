# RAB Engineering Skill System V2 — Patch Package

## What this package changes

This is an additive Claude Code overlay. It preserves the original agent/skill/command knowledge while placing it in Claude Code's native project layout:

- `CLAUDE.md` — master rules and precedence
- `.claude/agents/` — existing agents plus orchestrator, environment guardian, regression auditor, release guardian
- `.claude/skills/` — existing skills plus environment, project intelligence, dependency mapping, surgical patching, regression testing, engineering state
- `.claude/commands/` — existing slash commands with unsafe audit auto-patching changed to approval-gated flow, plus `/audit`, `/audit-css`, `/patch-approved`, `/regression-test`, `/release-check`
- `scripts/` — backup, diff hygiene verifier, and DEV preflight helpers
- `docs/engineering/` — state/decision/finding templates

## Install

1. Make a separate backup/commit of your current DEV checkout before installing this overlay.
2. Extract this ZIP at the **root of the DEV repository** (expected `/home/myadmin/proyekgmn-dev`), preserving the `.claude` hidden directory.
3. Review the resulting `CLAUDE.md` and `.claude/` files before using Claude Code. If you already have a `CLAUDE.md` or `.claude/` directory, merge manually; do not overwrite local customizations blindly.
4. Make scripts executable if the archive tool did not preserve permissions: `chmod +x scripts/*.sh`.
5. Run `scripts/dev_preflight.sh` from the DEV repository. It must identify the expected DEV checkout. Then independently verify the served DEV docroot and effective DB connection in `php-func/function.all.php`.
6. Copy `docs/engineering/ENGINEERING_STATE.template.md` to `docs/engineering/ENGINEERING_STATE.md` only when starting a tracked engineering task. Do not create state files for no-op chats.
7. Start Claude Code in the DEV repository and test `/audit-css <one-module>` first. It must remain read-only.

## Important

- This package does not patch application PHP/JS/CSS or database schema.
- No deployment or LIVE write is included or permitted.
- `scripts/verify_patch_diff.sh` checks that a file differs from its backup and that `git diff --check` reports no whitespace errors. It is **not** a functional test, security proof, or approval mechanism.
- The environment preflight checks the expected checkout path and Git metadata, but cannot prove Apache/Nginx docroot or the application's effective DB connection. Those require separate verification.
- Existing command/agent assumptions about tools such as `rg`, PostgreSQL MCP, browser automation, or test runners must be checked in the actual Claude Code environment. Missing tools must be reported, not simulated.
- A 9/10 score is a target, not a guarantee. Re-score only after validating installation, tool availability, and representative audit/patch/test workflows.
