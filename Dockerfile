# Imagen del sitio: PHP 8.3 con Apache, sirviendo solo la carpeta public/.
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php = Off\ndate.timezone = America/Lima\n' > "$PHP_INI_DIR/conf.d/sitio.ini" \
    && sed -ri 's!/var/www/html!/var/www/app/public!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!^ServerTokens .*!ServerTokens Prod!; s!^ServerSignature .*!ServerSignature Off!' /etc/apache2/conf-available/security.conf

# El sitio no usa paquetes de Composer al ejecutarse: vendor/ solo sirve para las pruebas.
COPY bootstrap.php /var/www/app/
COPY config /var/www/app/config
COPY controllers /var/www/app/controllers
COPY core /var/www/app/core
COPY models /var/www/app/models
COPY public /var/www/app/public
COPY routes /var/www/app/routes
COPY views /var/www/app/views

HEALTHCHECK --interval=5s --timeout=3s --retries=20 \
    CMD curl -fsS -o /dev/null http://localhost/index.php || exit 1
