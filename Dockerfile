FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql

# Configure Apache to listen on Render's port
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Copy the complete project
COPY . /var/www/bookflow

# Copy public files into Apache's document root
COPY public/ /var/www/html/

EXPOSE 10000
