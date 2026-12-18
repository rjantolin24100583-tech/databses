FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql

COPY pos-reports-1/ /var/www/html/pos-reports-1/
COPY pos-reports/ /var/www/html/pos-reports-2/

EXPOSE 80
