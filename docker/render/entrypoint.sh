#!/usr/bin/env sh
set -eu

PORT="${PORT:-10000}"

# Bind Apache to the port assigned by Render
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Prepare Aiven MySQL SSL CA certificate if passed inline via environment variables
if [ -z "${MYSQL_ATTR_SSL_CA:-}" ] || [ ! -f "${MYSQL_ATTR_SSL_CA}" ]; then
    if [ -n "${MYSQL_ATTR_SSL_CA_BASE64:-}" ]; then
        printf '%s' "${MYSQL_ATTR_SSL_CA_BASE64}" | base64 -d > /etc/ssl/certs/aiven-ca.pem
        chmod 644 /etc/ssl/certs/aiven-ca.pem
        export MYSQL_ATTR_SSL_CA="/etc/ssl/certs/aiven-ca.pem"
    elif [ -n "${MYSQL_ATTR_SSL_CA_PEM:-}" ]; then
        printf '%s\n' "${MYSQL_ATTR_SSL_CA_PEM}" | sed 's/\\n/\n/g' > /etc/ssl/certs/aiven-ca.pem
        chmod 644 /etc/ssl/certs/aiven-ca.pem
        export MYSQL_ATTR_SSL_CA="/etc/ssl/certs/aiven-ca.pem"
    fi
fi

# Ensure Laravel writable directories exist with proper permissions
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache

# Clear cached configuration and routes on startup as required
php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan storage:link --no-interaction || true

exec apache2-foreground
