#!/usr/bin/env bash
# Dijalankan di server oleh GitHub Actions: bash -s -- <DEPLOY_PATH> <RELEASE>
#
# Struktur:
#   $BASE/releases/<rilis>/   kode tiap rilis (5 terakhir disimpan untuk rollback)
#   $BASE/shared/.env         konfigurasi server (dibuat sekali, tidak pernah ditimpa)
#   $BASE/shared/storage/     unggahan, log, cache, backup
#   $BASE/current  ->  releases/<rilis aktif>   (document root nginx: $BASE/current/public)
set -euo pipefail

BASE="$1"
RELEASE="$2"
ARCHIVE="/tmp/sim-perumahan-$RELEASE.tgz"
DIR="$BASE/releases/$RELEASE"
PHP="${PHP_BIN:-php}"

if [ ! -f "$BASE/shared/.env" ]; then
    echo "✗ $BASE/shared/.env belum ada. Buat dari deploy/env.production.example (lihat README bagian Deploy)." >&2
    rm -f "$ARCHIVE"
    exit 1
fi

FIRST_DEPLOY=false
[ -L "$BASE/current" ] || FIRST_DEPLOY=true

echo "→ Mengekstrak rilis $RELEASE"
mkdir -p "$DIR" "$BASE/shared/storage"
tar -xzf "$ARCHIVE" -C "$DIR"
rm -f "$ARCHIVE"

# storage & .env bersama antarrilis
mkdir -p "$BASE/shared/storage"/{app/public,app/private,framework/cache/data,framework/sessions,framework/views,logs}
ln -sfn "$BASE/shared/storage" "$DIR/storage"
ln -sfn "$BASE/shared/.env" "$DIR/.env"
mkdir -p "$DIR/bootstrap/cache"

cd "$DIR"
"$PHP" artisan storage:link --force >/dev/null

echo "→ Migrasi database"
"$PHP" artisan migrate --force

if [ "$FIRST_DEPLOY" = true ] && grep -qE '^SIM_DEMO=true' "$BASE/shared/.env"; then
    echo "→ Deploy pertama + mode demo: mengisi data demo"
    "$PHP" artisan db:seed --force
fi

echo "→ Cache konfigurasi, rute, view"
"$PHP" artisan optimize

echo "→ Mengaktifkan rilis"
ln -sfn "$DIR" "$BASE/current.tmp"
mv -Tf "$BASE/current.tmp" "$BASE/current"

# proses jangka panjang memuat ulang kode baru (Supervisor menyalakannya kembali)
"$PHP" artisan queue:restart || true
"$PHP" artisan reverb:restart || true

# OPcache memakai path lama sampai PHP-FPM dimuat ulang (butuh sudo tanpa kata sandi untuk perintah ini)
if [ -n "${PHP_FPM_SERVICE:-}" ]; then
    sudo -n systemctl reload "$PHP_FPM_SERVICE" || echo "! Gagal reload $PHP_FPM_SERVICE (lewati)"
fi

echo "→ Membersihkan rilis lama"
cd "$BASE/releases" && ls -1t | tail -n +6 | xargs -r rm -rf

echo "✓ Rilis $RELEASE aktif"
