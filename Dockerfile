# Gunakan PHP 8.2 dengan Apache
FROM php:8.2-apache

# Install dependensi sistem
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Install Composer dari image resmi Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory di dalam container
WORKDIR /var/www/html

# Copy seluruh file Laravel ke dalam container
COPY . .

# Install dependensi Laravel
RUN composer install --no-dev --optimize-autoloader

# Set permission agar Laravel dapat menulis ke storage & cache
RUN chown -R www-data:www-data storage bootstrap/cache

# Set DocumentRoot Apache ke folder Laravel "public"
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/apache2.conf

# Aktifkan Apache mod_rewrite (penting untuk Laravel)
RUN a2enmod rewrite

# Expose port 80 (akan di-mapping oleh docker-compose)
EXPOSE 80

# Jalankan Apache
CMD ["apache2-foreground"]