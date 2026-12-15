FROM php:8.4-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libxml2-dev libzip-dev unzip git && docker-php-ext-install pdo_mysql mbstring dom xml xmlwriter bcmath zip opcache && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
FROM base AS dependencies
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs && composer install --no-interaction --prefer-dist --optimize-autoloader
FROM node:24-bookworm-slim AS assets
WORKDIR /build
COPY package*.json ./
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi
COPY vite.config.js ./
COPY resources resources
RUN npm run build
FROM base AS runtime
COPY --from=dependencies /var/www/html /var/www/html
COPY --from=assets /build/public/build public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/seats.ini
COPY docker/entrypoint.sh /usr/local/bin/seats-entrypoint
RUN chmod +x /usr/local/bin/seats-entrypoint && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["seats-entrypoint"]
CMD ["apache2-foreground"]
