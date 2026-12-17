#!/bin/bash
# Dijalankan otomatis oleh GitHub Actions lewat SSH setiap ada perubahan di main.
# Bisa juga dijalankan manual di Terminal Hostinger:
#   bash ~/domains/sis.smkpag.sch.id/public_html/deploy/remote-update.sh
# Yang dilakukan: ambil kode terbaru, composer install, migrate, optimize.
# Tidak menyentuh .env, vendor, storage, atau situs lain di akun ini.

set -euo pipefail

# Semua isi ada di dalam fungsi supaya bash membaca skrip utuh dulu sebelum
# menjalankannya (aman saat dikirim lewat `ssh ... 'bash -s' < skrip`).
main() {
    APP_DIR="${APP_DIR:-$HOME/domains/sis.smkpag.sch.id/public_html}"
    BRANCH="${BRANCH:-main}"
    REPO_URL="${REPO_URL:-https://github.com/giman22/informasi_smk.git}"
    export PATH="/opt/alt/php84/usr/bin:$PATH"

    cd "$APP_DIR"
    echo "== Deploy $(date '+%Y-%m-%d %H:%M:%S') di $APP_DIR"

    if [ ! -f .env ]; then
        echo "File .env tidak ada di $APP_DIR. Deploy dibatalkan."
        exit 1
    fi

    # 1. Ambil kode terbaru. Diulang beberapa kali kalau auto-deploy Hostinger
    #    kebetulan sedang menarik kode di saat yang sama (git sedang terkunci).
    if [ -d .git ]; then
        for coba in 1 2 3 4 5 6; do
            if git fetch --quiet "$REPO_URL" "$BRANCH" && git reset --quiet --hard FETCH_HEAD; then
                break
            fi
            if [ "$coba" = 6 ]; then
                echo "Gagal mengambil kode dari GitHub."
                exit 1
            fi
            echo "Git sedang dipakai, coba lagi dalam 10 detik..."
            sleep 10
        done
        echo "Kode sekarang di commit $(git rev-parse --short HEAD): $(git log -1 --format=%s)"
    else
        echo "Folder ini bukan repo git, lewati git pull (mengandalkan auto-deploy Hostinger)."
    fi

    # 2. Paket PHP (cepat kalau tidak ada yang berubah).
    COMPOSER_BIN="$(command -v composer2 || command -v composer)"
    "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --no-progress

    # 3. Database dan cache.
    php artisan migrate --force
    php artisan optimize
    php artisan filament:optimize || true

    echo "== Selesai."
}

main "$@" < /dev/null
