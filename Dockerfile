FROM php:8.2-apache

# Install PDO MySQL and utilities
RUN apt-get update \
  && apt-get install -y --no-install-recommends libzip-dev unzip git \
  && docker-php-ext-install pdo pdo_mysql mysqli \
  && a2enmod rewrite \
  && rm -rf /var/lib/apt/lists/*

# Copy app
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
CMD ["apache2-foreground"]
