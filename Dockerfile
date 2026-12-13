# Stage 1: Build Frontend Assets
FROM node:20-alpine as frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# Stage 2: Serve application
FROM php:8.2-apache

# Install PHP extensions needed by Laravel (SQLite + PostgreSQL)
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
    libzip-dev zip unzip git curl libsqlite3-dev \
    libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install gd zip pdo pdo_sqlite pdo_mysql pdo_pgsql opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite for clean URLs
RUN a2enmod rewrite headers

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .

# Copy built frontend assets
COPY --from=frontend /app/public/build ./public/build

# Set Laravel storage permissions
RUN mkdir -p storage/logs storage/framework/cache storage/framework/sessions \
             storage/framework/views bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Install PHP dependencies (no dev)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Configure Apache to serve Laravel's public folder
COPY docker/apache-laravel.conf /etc/apache2/sites-available/000-default.conf

# PHP production config
RUN echo "opcache.enable=1\nopcache.memory_consumption=128\nexpose_php=Off" \
    >> /usr/local/etc/php/conf.d/laravel.ini
RUN echo "upload_max_filesize=6M\npost_max_size=8M" > /usr/local/etc/php/conf.d/uploads.ini

# Entrypoint script to run migrations and start Apache
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 80

CMD ["/start.sh"]
