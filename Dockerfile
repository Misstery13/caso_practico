# syntax=docker/dockerfile:1

# ---------- Etapa 1: builder (compila extensiones e instala dependencias sin dev) ----------
FROM php:8.4-fpm-alpine AS builder
RUN apk add --no-cache $PHPIZE_DEPS postgresql-dev unzip \
    && docker-php-ext-install pdo_pgsql opcache pcntl \
    && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html
# Primero solo composer.*: la capa de vendor/ se reutiliza mientras no cambien las dependencias.
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize

# ---------- Etapa 2: runtime de la API y del worker (sin compiladores ni Composer) ----------
FROM php:8.4-fpm-alpine AS runtime
RUN apk add --no-cache libpq \
    && addgroup -S appuser && adduser -S -D -H -G appuser appuser \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php=Off\n' > "$PHP_INI_DIR/conf.d/zz-seguro.ini"
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
WORKDIR /var/www/html
# El código queda de root y solo lectura para appuser; solo puede escribir donde Laravel lo necesita.
COPY --from=builder /var/www/html ./
RUN chown root:root . && chmod 755 . && chown -R appuser:appuser storage bootstrap/cache
COPY --chmod=755 <<'EOF' /usr/local/bin/entrypoint
#!/bin/sh
set -e
# Sin APP_KEY en .env: se genera una sola vez y se guarda en el volumen compartido de storage,
# así la API y el worker usan la misma clave y no hay secretos en el repositorio.
if [ -z "$APP_KEY" ]; then
    f=storage/app/.app_key
    [ -s "$f" ] || (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$f")
    APP_KEY=$(cat "$f"); export APP_KEY
fi
# Solo la API migra y cachea la configuración; el worker espera a que la API esté healthy.
if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force
    php artisan optimize
fi
exec "$@"
EOF
USER appuser
EXPOSE 9000
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---------- Etapa 3: web (Nginx sin root, único punto de entrada HTTP) ----------
FROM nginxinc/nginx-unprivileged:alpine AS web
COPY --from=builder /var/www/html/public /var/www/html/public
COPY <<'EOF' /etc/nginx/conf.d/default.conf
server {
    listen 8080;
    root /var/www/html/public;
    server_tokens off;
    client_max_body_size 2m;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options DENY always;
    add_header Referrer-Policy no-referrer always;

    location / {
        try_files $uri /index.php?$query_string;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_pass app:9000;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    }

    # Cualquier otro .php no se ejecuta.
    location ~ \.php$ {
        return 404;
    }
}
EOF
