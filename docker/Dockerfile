# syntax=docker/dockerfile:1
# Imagen única del LMS UES. El mismo contenedor cumple cuatro roles según su comando
# (docker/entrypoint.sh): web (nginx + php-fpm), horizon, scheduler y reverb.
# Se construye desde la raíz del repositorio: docker build -f docker/Dockerfile .

# 1. Dependencias de PHP. Con COMPOSER_DEV=1 se instalan las de desarrollo:
#    los seeders de la demo usan Faker (staging). En producción: COMPOSER_DEV=0.
FROM composer:2 AS vendor
ARG COMPOSER_DEV=1
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader \
        --ignore-platform-reqs $([ "$COMPOSER_DEV" = "1" ] || echo --no-dev)

# 2. Recursos de Vite. Tailwind lee también vendor/ y app/, por eso se copia todo.
FROM oven/bun:1.2-alpine AS assets
WORKDIR /app
COPY package.json bun.lock ./
RUN bun install --frozen-lockfile
COPY . .
COPY --from=vendor /app/vendor ./vendor
# La clave pública de Reverb queda en el JS. El host y el puerto se toman del navegador (resources/js/echo.js).
ARG VITE_REVERB_APP_KEY=lms-staging-key
ENV VITE_APP_NAME="LMS UES" \
    VITE_REVERB_APP_KEY=${VITE_REVERB_APP_KEY}
RUN bun run build

# 3. Imagen final
FROM php:8.4-fpm-alpine
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN install-php-extensions pdo_pgsql intl zip pcntl bcmath opcache \
    && apk add --no-cache nginx supervisor curl su-exec tzdata

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-lms.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-lms.conf
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/lms-entrypoint
RUN chmod +x /usr/local/bin/lms-entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-interaction \
    && rm -f .env bootstrap/cache/*.php \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80 8080
ENTRYPOINT ["lms-entrypoint"]
CMD ["web"]
