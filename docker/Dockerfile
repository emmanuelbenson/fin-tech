# Use PHP 8.4 FPM as base
FROM php:8.4-fpm

# Install system dependencies for Laravel & PostgreSQL
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libpq-dev \
    libzip-dev \
    netcat-openbsd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions required by Laravel 11
RUN docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd zip
RUN pecl install redis && docker-php-ext-enable redis

# Get latest Composer from the official image
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy app files
COPY . .

# Install dependencies at build time
RUN composer install --no-interaction --optimize-autoloader --no-dev

# Create non-privileged user for security
RUN useradd -G www-data,root -u 1000 -d /home/dev dev && \
    mkdir -p /home/dev/.composer && \
    chown -R dev:dev /home/dev

# Copy the entrypoint script and set permissions as root
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Switch to non-privileged user
USER dev

# Set the entrypoint
ENTRYPOINT ["entrypoint.sh"]
