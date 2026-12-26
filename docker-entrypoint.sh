#!/bin/sh
set -e

PORT="${PORT:-8080}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "Invalid PORT value: $PORT, defaulting to 8080"
        PORT=8080
        ;;
esac

# Idempotently bind Apache to Railway's dynamic PORT
sed -i -E "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure persistent SQLite directory exists and is writable by Apache
DB_FILE="${DB_PATH:-/var/data/fraudeye.db}"
DB_DIR="$(dirname "$DB_FILE")"
mkdir -p "$DB_DIR"
chown -R www-data:www-data "$DB_DIR" || true
chmod 775 "$DB_DIR" || true

# Seed DB file from bundled copy only if volume is empty and bundled copy exists
if [ ! -f "$DB_FILE" ] && [ -f /var/www/html/api/db/fraudeye.db ]; then
    cp /var/www/html/api/db/fraudeye.db "$DB_FILE"
    chown www-data:www-data "$DB_FILE" || true
    chmod 664 "$DB_FILE" || true
fi

# Verify DB can be initialized on startup (creates schema cleanly on fresh volume)
su -s /bin/sh www-data -c "DB_PATH=\"${DB_FILE}\" APP_ENV=\"${APP_ENV:-production}\" php -r \"require '/var/www/html/api/db.php';\"" || echo "Warning: DB initialization deferred to first request"

exec apache2-foreground
