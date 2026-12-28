# PHP + Apache image for Render or any other Docker host
FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite \
 && echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
 && sed -i 's/\*:80>/*:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'upload_max_filesize=8M\npost_max_size=170M\nmax_file_uploads=20\n' > "$PHP_INI_DIR/conf.d/shop.ini"
# Render sets PORT itself. Photos are also kept in the database because the disk is wiped on restart.
ENV PORT=10000 UPLOADS_IN_DB=1
COPY . /var/www/html/
CMD ["sh", "-c", "php database/setup.php && chown -R www-data:www-data uploads database && exec apache2-foreground"]
