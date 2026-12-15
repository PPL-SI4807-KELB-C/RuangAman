# ---------- Tahap 1: build aset front-end (Vite + Tailwind) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---------- Tahap 2: dependensi PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader --ignore-platform-reqs

# ---------- Tahap 3: runtime PHP + Apache ----------
FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libicu-dev unzip ca-certificates \
    && docker-php-ext-install pdo_mysql zip intl opcache bcmath \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

# DocumentRoot ke /public dan izinkan .htaccess Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf "upload_max_filesize=12M\npost_max_size=60M\nexpose_php=Off\n" > "$PHP_INI_DIR/conf.d/ruangaman.ini"

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN php artisan package:discover --ansi \
    && chmod +x docker/entrypoint.sh \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R www-data:www-data storage bootstrap/cache public \
        /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
        /etc/apache2 /etc/apache2/ports.conf /etc/apache2/sites-available

ENV PORT=8080
EXPOSE 8080

# Jalankan sebagai pengguna non-root (Trivy DS-0002). Port 8080 > 1024 sehingga
# Apache tidak butuh hak root.
USER www-data

# Trivy DS-0026: cek kesehatan lewat endpoint /up bawaan Laravel.
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${PORT}/up" || exit 1
ENTRYPOINT ["docker/entrypoint.sh"]
