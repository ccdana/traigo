# Backend de Traigo: API de la app y tienda web.
#   compose.yaml       → desarrollo en tu PC (etapa «dev»)
#   compose.prod.yaml  → servidor (etapas «prod» para PHP y «web» para Nginx)

# ---- PHP-FPM con lo que necesita Traigo ------------------------------------
# Bookworm a propósito: trae pg_dump 15, la misma versión que la base.
FROM php:8.4-fpm-bookworm AS base

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev postgresql-client tzdata unzip; \
    docker-php-ext-configure gd --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" gd opcache pdo_pgsql pgsql zip; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php/traigo.ini /usr/local/etc/php/conf.d/zz-traigo.ini
COPY docker/entrypoint.sh /usr/local/bin/traigo-entrypoint
COPY docker/respaldo.sh /usr/local/bin/traigo-respaldo
# Si el repositorio se copió desde Windows con CRLF, los scripts no arrancarían.
RUN sed -i 's/\r$//' /usr/local/bin/traigo-entrypoint /usr/local/bin/traigo-respaldo \
    && chmod 755 /usr/local/bin/traigo-entrypoint /usr/local/bin/traigo-respaldo

WORKDIR /var/www/html
ENTRYPOINT ["traigo-entrypoint"]
CMD ["php-fpm"]

# ---- Dependencias de PHP, sin las de desarrollo ----------------------------
FROM base AS vendor
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
    --no-scripts --no-autoloader
COPY . .
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction

# ---- Estilos y scripts de la tienda ----------------------------------------
# Al compilar se descargan las tipografías de Bunny Fonts: hace falta internet.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
# Con vendor: Tailwind también lee las vistas de paginación de Laravel.
COPY --from=vendor /var/www/html ./
RUN npm run build

# ---- Desarrollo: el código se monta desde tu PC ----------------------------
FROM base AS dev
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# ---- Producción -------------------------------------------------------------
FROM base AS prod
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/produccion.ini /usr/local/etc/php/conf.d/zz-traigo-produccion.ini
COPY --from=vendor /var/www/html ./
COPY --from=assets /app/public/build ./public/build
RUN rm -rf public/storage \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

# ---- Nginx: recursos estáticos de la misma compilación que PHP --------------
FROM nginx:stable-alpine AS web
COPY docker/nginx/templates/http.conf.template /etc/nginx/templates/default.conf.template
COPY --from=prod /var/www/html/public /var/www/html/public
