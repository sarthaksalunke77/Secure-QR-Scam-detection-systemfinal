#!/bin/sh
set -e

PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

DB_DIR="$(dirname "${DB_PATH:-/var/data/fraudeye.db}")"
mkdir -p "$DB_DIR"
chown -R www-data:www-data "$DB_DIR" || true

# Seed DB file from bundled copy only if volume is empty and bundled copy exists
if [ ! -f "${DB_PATH:-/var/data/fraudeye.db}" ] && [ -f /var/www/html/api/db/fraudeye.db ]; then
    cp /var/www/html/api/db/fraudeye.db "${DB_PATH:-/var/data/fraudeye.db}"
    chown www-data:www-data "${DB_PATH:-/var/data/fraudeye.db}" || true
fi

exec apache2-foreground

