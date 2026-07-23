# Sistema de Tickets de Soporte Técnico — ISSEMyM

Aplicación web para la gestión de tickets de soporte técnico del Departamento de Informática del Centro Médico ISSEMyM.

## Estado actual

- Interfaz moderna basada en Bootstrap 5 (plantilla MyResume).
- Backend en PHP con MySQL.
- Login con sesiones para proteger vistas administrativas.

## Estructura

- `tickets/` — aplicación principal (HTML/PHP/JS/CSS).
- `database/` — scripts SQL para crear la base de datos local.

## Configuración

Editar `tickets/config/db.php` para cambiar entre desarrollo local y producción.

## Desarrollo local (servidor PHP integrado)

1. Crear la base de datos con `database/ticket_db.sql`.
2. Desde la carpeta `tickets/` ejecutar:
   ```bash
   php -S localhost:8000 -t . router.php
   ```
3. Acceder a `http://localhost:8000/`.

### Credenciales de prueba

- Usuario: `admin`
- Contraseña: `admin123`

## Desarrollo local (XAMPP/WAMP)

1. Copiar la carpeta `tickets/` dentro de `htdocs/`.
2. Crear la base de datos con `database/ticket_db.sql`.
3. Acceder a `http://localhost/tickets/`.
