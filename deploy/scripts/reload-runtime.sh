#!/usr/bin/env bash
# Called from the active release, after migrations and cache generation.
set -euo pipefail
sudo systemctl reload "php$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')-fpm"
sudo -u www-data php artisan queue:restart

# A restart signal only reaches live workers. Recover workers that Supervisor
# gave up starting while the previous release was broken.
if systemctl is-active --quiet supervisor; then
    # Supervisor returns 3 when a listed process is stopped.
    workers=$(sudo supervisorctl status || [[ $? -eq 3 ]])
    while read -r name state _; do
        case "$name $state" in
            vita-origin-worker:*' FATAL'|vita-origin-worker:*' EXITED')
                sudo supervisorctl start "$name"
                ;;
        esac
    done <<< "$workers"
fi
