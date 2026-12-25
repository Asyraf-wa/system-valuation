FROM php:8.3-apache

# Web root = public/, allow .htaccess, real visitor IP from Cloudflare
RUN a2enmod headers deflate remoteip \
 && sed -ri 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf \
 && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && printf 'RemoteIPHeader CF-Connecting-IP\nRemoteIPInternalProxy 10.0.0.0/8 172.16.0.0/12 127.0.0.1\n' > /etc/apache2/conf-enabled/remoteip.conf \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY . /var/www/html

# Contributions live outside the web root and must be writable by PHP
RUN mkdir -p /var/www/html/data/private/contributions \
 && chown -R www-data:www-data /var/www/html/data/private \
 && chmod 700 /var/www/html/data/private

EXPOSE 80
