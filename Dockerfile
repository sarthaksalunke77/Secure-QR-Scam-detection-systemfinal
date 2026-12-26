FROM php:8.2-apache

# Install system dependencies for SQLite3 and enable required PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Fail build fast if any required PHP extension is missing
RUN php -r 'foreach (["pdo","pdo_sqlite","curl","openssl","mbstring","json","filter"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Missing extension: $e\n"); exit(1); } }'

# Harden PHP runtime for production
RUN { \
        echo 'expose_php = Off'; \
        echo 'display_errors = Off'; \
        echo 'log_errors = On'; \
        echo 'error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT'; \
        echo 'session.cookie_httponly = 1'; \
        echo 'session.use_strict_mode = 1'; \
        echo 'session.cookie_samesite = Lax'; \
        echo 'date.timezone = Asia/Kolkata'; \
        echo 'max_execution_time = 60'; \
        echo 'memory_limit = 256M'; \
    } > /usr/local/etc/php/conf.d/fraudeye-production.ini

# Allow .htaccess overrides inside /var/www/html and silence FQDN warning
RUN echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && printf '<Directory /var/www/html>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' \
        > /etc/apache2/conf-available/fraudeye.conf \
    && a2enconf servername fraudeye

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
    && mkdir -p /var/data /var/www/html/api/db \
    && chown -R www-data:www-data /var/data /var/www/html/api/db

ENV APP_ENV=production \
    DB_PATH=/var/data/fraudeye.db \
    PORT=8080

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
