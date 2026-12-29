FROM php:8.2-fpm

# Install PDO MySQL extension for database connectivity
RUN docker-php-ext-install pdo_mysql

WORKDIR /var/www/html

# Copy project files
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000
