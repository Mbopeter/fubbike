FROM php:8.4-apache

# Install system dependencies and PHP extensions required by Laravel 12 + PostgreSQL/MySQL/SQLite
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libicu-dev \
    sqlite3 \
    libsqlite3-dev \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j"$(nproc)" \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    pdo_sqlite \
    mbstring \
    bcmath \
    intl \
    zip \
    gd \
    opcache \
  && a2enmod rewrite headers \
  && rm -rf /var/lib/apt/lists/*

# Enable production OPcache defaults inside Apache
RUN { \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=128"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=10000"; \
    echo "opcache.validate_timestamps=0"; \
    echo "opcache.save_comments=1"; \
  } > /usr/local/etc/php/conf.d/opcache-recommended.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy dependency manifests first for layer caching, then install production PHP vendors
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts

# Copy application source
COPY . .
RUN composer dump-autoload --no-dev --optimize \
  && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
  && APP_KEY="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=" php artisan package:discover --ansi \
  && chown -R www-data:www-data storage bootstrap/cache

# Configure Apache vhost and Linux LF-clean entrypoint script
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/render-entrypoint.sh \
  && chmod +x /usr/local/bin/render-entrypoint.sh

EXPOSE 10000

CMD ["/usr/local/bin/render-entrypoint.sh"]
