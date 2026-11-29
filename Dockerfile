FROM php:8.1.34-apache

# 1. Bring Composer 2 into the image permanently from the official Docker image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 2. Install native OS development packages required by GD and Zip extensions
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libonig-dev \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# 3. Configure and install core PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" mysqli gd zip mbstring

# 4. Permanently enable the Apache mod_rewrite module for .htaccess routing overrides
RUN a2enmod rewrite

# 5. Create an Apache configuration snippet to explicitly pass the variables to PHP
RUN echo "PassEnv DB_HOST DB_NAME DB_USER DB_PASSWORD" > /etc/apache2/conf-available/expose-env.conf \
    && a2enconf expose-env

# 6. Ensure the PHP session storage directory exists and is fully writable by Apache
RUN mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && chmod -R 777 /var/lib/php/sessions

# Set working directory context root
WORKDIR /var/www/html

# Ensure log directory exists and is writable by Apache (www-data)
RUN mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/logs \
    && chmod 775 /var/www/html/logs \
    && ln -sf /var/www/html/logs/apache_error.log /var/log/apache2/error.log \
    && ln -sf /var/www/html/logs/apache_access.log /var/log/apache2/access.log
