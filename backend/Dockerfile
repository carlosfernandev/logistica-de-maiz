FROM php:8.4-cli-alpine AS builder

RUN apk add --no-cache $PHPIZE_DEPS git unzip libpq-dev icu-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

FROM php:8.4-cli-alpine AS runtime

RUN apk add --no-cache libpq icu-libs libzip oniguruma \
    && addgroup -S appgroup \
    && adduser -S -G appgroup -u 10001 appuser

COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

WORKDIR /var/www/html

COPY --from=builder /var/www/html /var/www/html

RUN sed -i 's/\r$//' /var/www/html/docker/entrypoint.sh \
    && chmod 755 /var/www/html/docker/entrypoint.sh \
    && mkdir -p \
        storage/app/comprobantes \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R appuser:appgroup storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

USER appuser

EXPOSE 8000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
