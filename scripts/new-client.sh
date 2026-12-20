#!/usr/bin/env bash
# Checklist stub for spinning a new client from the reusable core.
# Does not modify production. Expand as the core/client boundary hardens.
set -euo pipefail

SLUG="${1:-}"
if [[ -z "$SLUG" ]]; then
  echo "Usage: scripts/new-client.sh <client-slug>"
  exit 1
fi

echo "New client checklist: $SLUG"
echo "[ ] Create branch client/${SLUG}/main-work"
echo "[ ] Copy client/vita-origin -> client/${SLUG} and clear DEMO recipes"
echo "[ ] New DB name, CACHE_PREFIX, storage namespace, APP_KEY"
echo "[ ] Disable outbound integrations in .env"
echo "[ ] Run residue search for prior client names and lamlab"
echo "[ ] migrate:fresh --seed (DEMO only) + test suite"
echo "Done (manual checklist printed)."
