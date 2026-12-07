FROM php:8.5.13-cli-alpine3.23@sha256:a352b3a9bb1f630732a89721e99cbe4520d2d8ce75c24da8ff6f11ad9ebc0010 AS builder

COPY --from=composer:2.10.3 /usr/bin/composer /usr/local/bin/composer
RUN apk add --no-cache unzip
WORKDIR /var/www/html
ENV COMPOSER_ALLOW_SUPERUSER=1 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr

# Keep dependency installation cached when application source changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress \
    --no-scripts --no-autoloader

# Only application files needed for production autoload/package discovery.
COPY artisan ./
COPY app/ app/
COPY bootstrap/app.php bootstrap/providers.php bootstrap/
COPY config/ config/
COPY database/migrations/ database/migrations/
COPY database/seeders/ database/seeders/
COPY public/ public/
COPY resources/views/ resources/views/
COPY routes/ routes/
RUN mkdir -p bootstrap/cache storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM php:8.5.13-cli-alpine3.23@sha256:a352b3a9bb1f630732a89721e99cbe4520d2d8ce75c24da8ff6f11ad9ebc0010 AS runtime

ARG VCS_REF=local
LABEL org.opencontainers.image.source="https://github.com/gondrong-engineer/evolusi-pl-544597" \
      org.opencontainers.image.revision="${VCS_REF}" \
      org.opencontainers.image.description="Laravel task application with SQLite"

WORKDIR /var/www/html
ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_URL=http://127.0.0.1:8081 \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr \
    HOME=/home/app

# PHP CLI supplies these extensions; fail the build if the base changes.
RUN php -r 'foreach (["pdo_sqlite", "sqlite3", "mbstring", "dom", "xml", "fileinfo"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing extension: $ext\n"); exit(1); } }' \
    && addgroup -g 10001 app \
    && adduser -D -u 10001 -G app app

# Composer, its cache, build tools and dev packages stay in the builder.
COPY --from=builder /var/www/html/artisan ./
COPY --from=builder /var/www/html/app/ app/
COPY --from=builder /var/www/html/bootstrap/ bootstrap/
COPY --from=builder /var/www/html/config/ config/
COPY --from=builder /var/www/html/database/ database/
COPY --from=builder /var/www/html/public/ public/
COPY --from=builder /var/www/html/resources/ resources/
COPY --from=builder /var/www/html/routes/ routes/
COPY --from=builder /var/www/html/vendor/ vendor/
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY docker/healthcheck.php /usr/local/bin/app-healthcheck.php

RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs /data \
    && chown -R app:app storage bootstrap/cache /data \
    && chmod -R u+rwX storage bootstrap/cache /data

USER app:app
EXPOSE 8000
HEALTHCHECK --interval=10s --timeout=3s --start-period=30s --retries=3 \
    CMD ["php", "/usr/local/bin/app-healthcheck.php"]
ENTRYPOINT ["/usr/local/bin/app-entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--tries=1", "--no-reload"]
