FROM ubuntu:24.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    unzip \
    php8.3-fpm \
    php8.3-cli \
    php8.3-xml \
    php8.3-mbstring \
    php8.3-zip \
    php8.3-curl \
    php8.3-bcmath \
    php-mongodb \
    php-pcov \
    && sed -i 's|^listen = .*|listen = 0.0.0.0:9000|' /etc/php/8.3/fpm/pool.d/www.conf \
    && echo "pcov.enabled=1" > /etc/php/8.3/mods-available/pcov-custom.ini \
    && echo "pcov.directory=/var/www/html/app" >> /etc/php/8.3/mods-available/pcov-custom.ini \
    && echo "memory_limit=512M" > /etc/php/8.3/mods-available/memory.ini \
    && phpenmod pcov-custom memory \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache build/logs \
    && chmod -R 775 storage bootstrap/cache build

EXPOSE 9000
CMD ["php-fpm8.3", "-F"]
