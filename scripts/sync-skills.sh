#!/usr/bin/env bash
# Salin skill Claude Code (.claude/skills) ke Antigravity (.agent/skills).
# Sumber utama tetap .claude/skills — jalankan ulang setiap kali skill diubah.
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p .agent/skills
rsync -a --delete .claude/skills/ .agent/skills/
echo "Skill tersinkron: $(ls .agent/skills | tr '\n' ' ')"
