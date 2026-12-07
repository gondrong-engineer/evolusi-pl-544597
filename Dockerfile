FROM php:8.5-cli-trixie

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

# Composer binary only; the Laravel application has one build stage.
COPY --from=composer:2.10 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APP_ENV=local \
    APP_DEBUG=false \
    APP_URL=http://127.0.0.1:8080 \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr

# These extensions are supplied by the official PHP CLI image.
RUN php -r 'foreach (["pdo_sqlite", "sqlite3", "mbstring", "dom", "xml", "fileinfo"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing extension: $ext\n"); exit(1); } }'

# Cache dependency installation independently of application source changes.
COPY composer.json composer.lock ./
RUN composer install --prefer-dist --no-interaction --no-progress \
    --no-scripts --no-autoloader

COPY . .

RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /data \
    && composer dump-autoload --optimize --no-interaction \
    && chmod -R u+rwX storage bootstrap/cache /data \
    && chmod +x docker/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--tries=1", "--no-reload"]
