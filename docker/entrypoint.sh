#!/bin/sh
set -e
cd /var/www/html

# www-data diberi uid/gid pengguna host (WWW_UID/WWW_GID) supaya berkas yang dibuat aplikasi di storage/ tetap
# bisa diubah dari luar kontainer. /etc/passwd dan /etc/group disunting langsung (lebih cepat daripada usermod).
if [ -n "${WWW_UID:-}" ]; then
    sed -ri "s/^www-data:x:[0-9]+:[0-9]+:/www-data:x:${WWW_UID}:${WWW_GID:-$WWW_UID}:/" /etc/passwd
    sed -ri "s/^www-data:x:[0-9]+:/www-data:x:${WWW_GID:-$WWW_UID}:/" /etc/group
fi

sebagai_www() {
    setpriv --reuid=www-data --regid=www-data --init-groups "$@"
}

# Mode pengembangan (kode di-bind mount): vendor/ belum ada di host pada percobaan pertama.
if [ ! -f vendor/autoload.php ]; then
    echo "vendor/ belum ada: menjalankan composer install..."
    sebagai_www env COMPOSER_HOME=/tmp/composer composer install --no-interaction --prefer-dist --no-progress
fi

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Kontainer scheduler hanya menjalankan jadwal. Migrasi dan sinkron awal milik kontainer app,
# supaya dua proses tidak menulis ke SQLite yang sama saat start.
if [ "${PERAN:-web}" = "scheduler" ]; then
    exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
fi

DB="${DB_DATABASE:-/var/www/html/storage/app/database.sqlite}"
if [ ! -f "$DB" ]; then
    sebagai_www touch "$DB"
fi

sebagai_www php artisan migrate --force

# Tautan relatif: tetap benar di dalam kontainer maupun saat kode di-bind mount dari host.
[ -L public/storage ] || ln -s ../storage/app/public public/storage

# Belum ada berita sama sekali: tarik sekali di latar belakang supaya Apache tetap langsung jalan.
# Layar menampilkan "Menyiapkan berita..." dan memuat isinya sendiri begitu data masuk.
if sebagai_www php artisan berita:kosong >/dev/null 2>&1; then
    echo "Database berita kosong: sinkron awal di latar belakang..."
    (sebagai_www php artisan berita:sinkron --paksa || true) &
fi

exec "$@"
