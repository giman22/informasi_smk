#!/bin/bash
# Dijalankan cron Hostinger tiap menit. Bila kode baru dari GitHub sudah ditarik
# (git HEAD berubah), jalankan migrasi & cache sekali. Selain itu tidak melakukan apa pun.
#   cron:  * * * * *  bash /home/u511186487/domains/sis.smkpag.sch.id/public_html/deploy/pasca-deploy.sh
cd "$(dirname "$0")/.." || exit 1
exec 9>storage/app/.pasca-deploy.lock
flock -n 9 || exit 0

P=${PHP_BIN:-/opt/alt/php84/usr/bin/php}
HEAD=$(git rev-parse HEAD 2>/dev/null) || exit 0
TERAKHIR=$(cat storage/app/.deploy-head 2>/dev/null)
[ "$HEAD" = "$TERAKHIR" ] && exit 0

LOG=storage/logs/pasca-deploy.log
{
    echo "== $(date '+%F %T') deploy $HEAD"
    if [ -f composer.lock ] && [ "$(md5sum composer.lock | cut -d' ' -f1)" != "$(cat storage/app/.composer-lock 2>/dev/null)" ] && command -v composer >/dev/null; then
        composer install --no-dev --no-interaction --optimize-autoloader && md5sum composer.lock | cut -d' ' -f1 > storage/app/.composer-lock
    fi
    $P artisan optimize:clear \
        && $P artisan migrate --force \
        && $P artisan optimize \
        && $P artisan filament:optimize \
        && echo "$HEAD" > storage/app/.deploy-head \
        && echo "== selesai"
} >> "$LOG" 2>&1
