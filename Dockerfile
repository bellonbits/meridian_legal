FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pgsql gd intl zip bcmath opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/web
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY . .
RUN mkdir -p storage/logs storage/runtime web/cpresources web/uploads/media \
    && chown -R www-data:www-data storage web/cpresources web/uploads

EXPOSE 8080

CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i -E \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i -E \"s/:[0-9]+>/:${PORT}>/\" /etc/apache2/sites-available/*.conf; mkdir -p /tmp/craft-storage/runtime /tmp/craft-storage/logs && chown -R www-data:www-data /tmp/craft-storage; exec apache2-foreground"]
