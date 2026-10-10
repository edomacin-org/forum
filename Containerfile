FROM php:8.3-apache

# PHP extensions needed by the project.
# fileinfo and session are already built into the php image.
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpq-dev libpng-dev libjpeg-dev libwebp-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd pdo pdo_pgsql \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

# Apache document root is public/. Allow .htaccess so the front controller
# receives all requests that are not real files.
RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# PHP limits: images are up to 5 MB, so the request limit must be a bit higher.
RUN printf 'upload_max_filesize = 6M\npost_max_size = 20M\nexpose_php = Off\n' \
      > /usr/local/etc/php/conf.d/forum.ini

COPY . /var/www/html/

# Uploads live outside the web root and outside the code folder.
RUN mkdir -p /var/www/uploads \
 && chown www-data:www-data /var/www/uploads

EXPOSE 80