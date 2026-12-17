# Optional: run the app on Render / Railway / any Docker host.
# Needs an external MySQL database; set DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
FROM php:8.3-apache
RUN docker-php-ext-install mysqli && a2enmod rewrite \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && printf 'upload_max_filesize=4M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/uploads.ini
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/uploads
EXPOSE 80
