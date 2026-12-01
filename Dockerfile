FROM php:8.1-apache

# Install ekstensi MySQL untuk PHP
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Salin seluruh file proyek ke direktori web server Apache
COPY . /var/www/html/

# Berikan izin akses folder
RUN chown -R www-data:www-data /var/www/html
