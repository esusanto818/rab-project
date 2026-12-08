#!/usr/bin/env bash
set -euo pipefail
[ -f "/home/myadmin/proyekgmn-dev/.claude/backup_v20_20261207_130433/CLAUDE.md.bak" ] && cp "/home/myadmin/proyekgmn-dev/.claude/backup_v20_20261207_130433/CLAUDE.md.bak" "/home/myadmin/proyekgmn-dev/CLAUDE.md"
rm -rf "/home/myadmin/proyekgmn-dev/.claude/agents" "/home/myadmin/proyekgmn-dev/.claude/commands" "/home/myadmin/proyekgmn-dev/.claude/skills"
cp -r "/home/myadmin/proyekgmn-dev/.claude/backup_v20_20261207_130433/agents" "/home/myadmin/proyekgmn-dev/.claude/agents"
cp -r "/home/myadmin/proyekgmn-dev/.claude/backup_v20_20261207_130433/commands" "/home/myadmin/proyekgmn-dev/.claude/commands"
cp -r "/home/myadmin/proyekgmn-dev/.claude/backup_v20_20261207_130433/skills" "/home/myadmin/proyekgmn-dev/.claude/skills"
echo "[OK] Rollback ke versi v2.0 selesai!"
