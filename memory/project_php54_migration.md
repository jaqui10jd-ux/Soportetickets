---
name: project-php54-migration
description: El sistema de tickets se está migrando a PHP 5.4 para producción legacy; otro agente hace la migración del código y este entorno usa Docker para verificar compatibilidad.
metadata:
  type: project
---

El sistema de tickets ISSEMyM se está migrando desde PHP 7.4/8.x a **PHP 5.4** porque el servidor de producción corre esa versión (legacy, EOL 2015).

**Why:** El deployment en producción está limitado a PHP 5.4; no se puede actualizar el runtime. Otro agente de IA hace la baja del código (hay un `tickets/compat.php` con polyfills de `password_hash`/`password_verify` para PHP 5.2.6, y `includes/auth.php` ya fue portado: `session_status()` → `session_id() === ''`, `http_response_code()` → `header()`, sin type hints de retorno). El usuario usa este entorno para **verificar visualmente** que la migración funciona, no para escribirla.

**How to apply:**
- Cuando el usuario pida "ver el proyecto" o "probar la migración", usar la configuración en `docker/` (`Dockerfile` + `docker-compose.yml` + `php-dev.ini`) que levanta `php:5.4.45-apache` en el puerto 8080.
- El contenedor monta `tickets/` como volume — los cambios en Windows se ven en vivo al refrescar el navegador, no hace que rebuild.
- MySQL no se conteneriza: el compose apunta a `host.docker.internal` para reached el MySQL de XAMPP. Verificar siempre que el usuario `alan` tenga grant `'alan'@'%'` (no solo `@localhost`) y que XAMPP MySQL escuche en `0.0.0.0`.
- `tickets/config/db.php` fue modificado para leer `DB_HOST`/`DB_NAME`/`DB_USER`/`DB_PASS`/`DB_CHARSET` de variables de entorno con fallback a los valores locales — local XAMPP sigue funcionando igual, Docker inyecta sus valores vía `environment` del compose.
- Evitar introducir funciones de PHP 5.5+ en cualquier archivo nuevo. Si se necesita una, agregar el polyfill en `compat.php`.

Relacionado: [[project-issemym-stack]].