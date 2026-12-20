#!/usr/bin/env bash
# Zero-downtime-style release deploy for Vita-Origin.
#
# Layout on the server:
#   /var/www/vita-origin/releases/<timestamp>   one directory per release
#   /var/www/vita-origin/shared/.env            production environment (never in git)
#   /var/www/vita-origin/shared/storage         persistent storage (logs, private files, sessions)
#   /var/www/vita-origin/current -> releases/<timestamp>
#
# Usage: deploy/scripts/deploy.sh <git-ref>
set -euo pipefail

APP_ROOT=/var/www/vita-origin
REPO_URL=${REPO_URL:?Set REPO_URL to the git remote}
REF=${1:-main}
RELEASE="$APP_ROOT/releases/$(date +%Y%m%d%H%M%S)"

echo "→ Cloning $REF into $RELEASE"
git clone --depth 1 --branch "$REF" "$REPO_URL" "$RELEASE"
cd "$RELEASE"

ln -s "$APP_ROOT/shared/.env" .env
bash deploy/scripts/update-release.sh

echo "→ Switching release"
ln -s "$RELEASE" "$RELEASE.next"
mv -Tf "$RELEASE.next" "$APP_ROOT/current"
bash deploy/scripts/reload-runtime.sh

echo "→ Keeping the five most recent releases"
ls -1dt "$APP_ROOT"/releases/* | tail -n +6 | xargs -r rm -rf

echo "✓ Deployed $REF"
