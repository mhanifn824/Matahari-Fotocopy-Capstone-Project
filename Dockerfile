# ==============================================================================
# Stage 1: Frontend Assets Build (Vite + Tailwind CSS)
# ==============================================================================
FROM node:22-alpine AS frontend-builder

WORKDIR /app

COPY package.json package-lock.json* .npmrc* ./
RUN npm install --no-audit --no-fund

COPY vite.config.js ./
COPY resources/ ./resources/
COPY public/ ./public/

RUN npm run build

# ==============================================================================
# Stage 2: Production PHP + Apache Runtime
# Uses PHP 8.4 because config/database.php references Pdo\Mysql::ATTR_SSL_CA
# (introduced in PHP 8.4) and satisfies composer.json ("php": "^8.3").
# ==============================================================================
FROM php:8.4-apache

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

WORKDIR /var/www/html

# Install system dependencies and required PHP extensions
# Note: mbstring and fileinfo are compiled into official php:8.4-apache by default
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        bcmath \
        zip \
        gd \
        exif \
        pcntl \
    && php -m | grep -qi '^mbstring$' \
    && php -m | grep -qi '^fileinfo$' \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite and point DocumentRoot to /var/www/html/public with AllowOverride All
RUN a2enmod rewrite \
    && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && printf '%s\n' \
        '<VirtualHost *:80>' \
        '    ServerAdmin webmaster@localhost' \
        '    DocumentRoot /var/www/html/public' \
        '' \
        '    <Directory /var/www/html/public>' \
        '        Options -Indexes +FollowSymLinks' \
        '        AllowOverride All' \
        '        Require all granted' \
        '    </Directory>' \
        '' \
        '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
        '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
        '</VirtualHost>' \
        > /etc/apache2/sites-available/000-default.conf

# Apply custom PHP production configuration (25M upload limit, WIB timezone)
COPY docker/php-custom.ini /usr/local/etc/php/conf.d/99-custom.ini

# Install Composer 2 from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Pre-install vendor packages first for Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

# Copy application source and compiled Vite assets from Stage 1
COPY . .
COPY --from=frontend-builder /app/public/build ./public/build

# Ensure writable directories exist, finalize optimized autoloader, and set ownership
RUN mkdir -p \
        storage/app/private/berkas_pelanggan \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        public/images/stok \
    && composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data \
        storage \
        bootstrap/cache \
        public/images/stok \
    && chmod -R 775 \
        storage \
        bootstrap/cache \
        public/images/stok

# Copy dynamic Railway startup script, ensure LF endings, and make executable
COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
    && chmod +x /usr/local/bin/start.sh

EXPOSE 8080

CMD ["/usr/local/bin/start.sh"]

