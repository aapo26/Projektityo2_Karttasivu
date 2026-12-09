FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql

RUN printf "upload_max_filesize=6M\npost_max_size=8M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Kuvat tallennetaan julkisen web-kansion ulkopuolelle
RUN mkdir -p /var/www/uploads && chown www-data:www-data /var/www/uploads
