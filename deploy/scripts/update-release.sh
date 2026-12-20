#!/usr/bin/env bash
# Run as the deploy user. Laravel and its caches run as the PHP-FPM user.
set -euo pipefail
cd "$(dirname "$0")/../.."
release=$(pwd -P)
root=/var/www/vita-origin
shared="$root/shared/storage"
[[ $(dirname "$release") == "$root/releases" && .env -ef "$root/shared/.env" ]] || {
    echo "Expected a Vita-Origin production release linked to the shared .env." >&2
    exit 1
}
exec 9>"$(git rev-parse --git-dir)/deploy.lock"
flock 9
trap 'echo "Deployment failed. From the release directory retry: bash deploy/scripts/update-release.sh" >&2' ERR

sudo -u www-data mkdir -p "$shared"/{logs,app/private/assets,app/public,framework/{views,sessions,cache/data}}
ln -sfnT "$shared" .shared-storage
if [[ -L storage ]]; then
    [[ storage -ef "$shared" ]] || { echo "Unexpected storage link: $(readlink storage)" >&2; exit 1; }
    unlink storage
    git restore --worktree -- storage
fi
ln -sfnT "$shared/app/public" public/storage
sudo install -d -m 2775 -o "$(id -un)" -g www-data bootstrap/cache

# Discard generated manifests that may reference packages from the previous lockfile.
sudo -u www-data find bootstrap/cache -maxdepth 1 -name '*.php' -type f -delete
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
sudo -u www-data php artisan package:discover
HUSKY=0 npm ci --include=dev
npm run build
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
git config --local pull.ff only
git config --local pull.rebase false
git config --local core.hooksPath deploy/hooks

if [[ "$release" -ef "$root/current" ]]; then
    bash deploy/scripts/reload-runtime.sh
fi
echo "Vita-Origin release $(git rev-parse --short HEAD) ready."
