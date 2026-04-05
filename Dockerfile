FROM php:8.3-fpm

# Install standard dependencies natively mapped
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    supervisor \
    iputils-ping \
    dnsutils \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Ext bounds
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Redis ext
RUN pecl install redis && docker-php-ext-enable redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Strictly copying application structure
COPY . .

# Setting up Native Laravel deployment layers
RUN composer install --optimize-autoloader --no-dev
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Move natively created Supervisor command structure into OS path
COPY supervisor/gold-pricing-worker.conf /etc/supervisor/conf.d/gold-pricing-worker.conf
COPY supervisor/cron-worker.conf /etc/supervisor/conf.d/cron-worker.conf

CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
