# PHP 5.4.45 + Apache para probar la migración del sistema de tickets
# ISSEMyM contra una versión legacy de PHP (target producción: 5.4).
#
# Imagen oficial antigua (amd64, EOL 2015). Sólo para testing local de
# compatibilidad — NUNCA exponer a Internet.
FROM php:5.4.45-apache

# Apache: habilita mod_rewrite y permite .htaccess (algunas rutas del
# proyecto lo usan).
RUN a2enmod rewrite \
    && sed -ri -e 's!<Directory /var/www/>!<Directory /var/www/>\n    AllowOverride All!g' /etc/apache2/apache2.conf

# Extensiones PDO para MySQL (pdo, pdo_mysql, mysqlnd). El source de PHP
# ya viene en la imagen oficial, así que docker-php-ext-install no
# necesita descargar nada.
RUN docker-php-ext-install pdo pdo_mysql mysqlnd

# Document root apunta a /var/www/html/tickets (el proyecto se monta ahí).
RUN sed -ri -e 's!/var/www/html!/var/www/html/tickets!g' /etc/apache2/sites-available/000-default.conf

# php.ini de desarrollo: mostrar todos los errores (es lo que queremos
# cuando migramos a una versión vieja y buscamos incompatibilidades).
COPY php-dev.ini /usr/local/etc/php/php.ini