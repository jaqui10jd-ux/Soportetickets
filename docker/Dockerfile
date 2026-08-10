# PHP 5.2.17 + Apache 2.2 para probar la migración del sistema de tickets
# ISSEMyM contra la versión legacy real de producción (AppServ 2008, PHP 5.2.6).
#
# Imagen: clagomess/docker-php-5.2 — PHP 5.2.17 + Apache 2.2.3 + mysqli.
# Única imagen de PHP 5.2 con mantenimiento reciente en Docker Hub.
# NO usar en producción — sólo para testing local de compatibilidad.
FROM clagomess/docker-php-5.2:latest

# Apache: el docroot por defecto de la imagen es /srv/htdocs. El proyecto
# se monta en /srv/htdocs/tickets, así que cambiamos el docroot de Apache
# para que la URL raíz sirva directamente el proyecto (http://localhost:8080
# en vez de http://localhost:8080/tickets).
RUN sed -ri -e 's!/srv/htdocs!/srv/htdocs/tickets!g' \
    /opt/php-5.2.17/etc/apache2/httpd.conf \
    /opt/php-5.2.17/etc/apache2/extra/httpd-vhosts.conf 2>/dev/null || true

# php.ini de desarrollo: mostrar todos los errores. La imagen carga
# automáticamente los .ini de /opt/php-5.2.17/php.ini.d/.
COPY php-dev.ini /opt/php-5.2.17/php.ini.d/zz-dev.ini