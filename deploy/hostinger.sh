#!/bin/bash
# Pemasangan / pembaruan di shared hosting (Hostinger, cPanel) tanpa perlu SSH.
# Bisa dijalankan lewat Cron Job, misalnya:
#   APP_URL=https://sis.contoh.sch.id DB_DATABASE=u123_sis DB_USERNAME=u123_sis bash /home/u123/domains/sis.contoh.sch.id/public_html/deploy/hostinger.sh
# Aman dijalankan berulang kali. Log ditulis ke storage/logs/deploy.log.

set -e
cd "$(dirname "$0")/.."
mkdir -p storage/logs
exec >> storage/logs/deploy.log 2>&1
echo "===== Deploy $(date '+%Y-%m-%d %H:%M:%S') ====="

PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

set_env() {
    # set_env KEY VALUE : ganti atau tambah baris KEY=VALUE di .env
    if grep -q "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$2|" .env
    else
        echo "$1=$2" >> .env
    fi
}

if [ ! -f .env ]; then
    echo "Membuat .env dari .env.example"
    cp .env.example .env
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env ADMIN_PASSWORD ""
fi

# Nilai yang dikirim lewat variabel lingkungan ikut ditulis ke .env.
for key in APP_URL DB_HOST DB_DATABASE DB_USERNAME SEKOLAH_NAMA SEKOLAH_ALAMAT SEKOLAH_KOTA ADMIN_EMAIL; do
    if [ -n "${!key}" ]; then
        set_env "$key" "\"${!key}\""
    fi
done

"$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --no-progress

if ! grep -q '^APP_KEY=base64:' .env; then
    "$PHP_BIN" artisan key:generate --force
fi

"$PHP_BIN" artisan optimize:clear

for wajib in DB_PASSWORD ADMIN_PASSWORD; do
    if grep -Eq "^${wajib}=(\"\")?$" .env; then
        echo "${wajib} di .env masih kosong. Isi dulu lewat File Manager, lalu jalankan skrip ini lagi."
        exit 0
    fi
done

"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --force
"$PHP_BIN" artisan optimize
"$PHP_BIN" artisan filament:optimize || true

echo "Selesai."
