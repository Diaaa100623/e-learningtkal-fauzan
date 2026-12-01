FROM php:8.1-apache
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite \
    && docker-php-ext-enable pdo_sqlite
COPY . /var/www/html/
EXPOSE 80
