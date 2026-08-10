# Memoria del proyecto — Sistema de Tickets ISSEMyM

Documento de handoff para quien retome el proyecto. Cuenta qué se hizo, en qué estado quedó cada cosa, y qué decisiones hay que respetar.

---

## Contexto

Sistema de tickets de soporte técnico del Depto. de Informática del Centro Médico ISSEMyM (Toluca). PHP + MySQL + Bootstrap 5, desplegado en nginx + php-cgi en producción. En producción real, acceso por `localhost:83` en el server interno.

Stack local (dev):
- PHP 8.2.12 (XAMPP, `C:\xampp\php\php.exe`)
- MySQL 8.0 con PDO (`emulate_prepares = true` para evitar conflictos de collation)
- nginx 1.28.2 en `:83` + php-cgi en `127.0.0.1:9000`

Tabla principal: `tickets_soporte` (charset `utf8mb3_spanish_ci` legacy). Tablas añadidas en la migración: `roles`, `usuarios`, `tickets_historial`.

---

## Lo que se hizo en esta iteración

### 1. Roles, usuarios y trazabilidad

Antes: login hardcodeado `admin`/`admin123`, sin roles, técnicos en arreglo PHP estático, sin historial. Ahora:

- 3 roles seed en BD: **Administrador**, **Jefe de Informática**, **Ingeniero** (todos CRUD-ables con restricciones).
- Tabla `usuarios` con `password_hash` bcrypt. Soft-delete (`activo=0/1`).
- Tabla `tickets_historial` con eventos `creado`, `asignado`, `en_atencion`, `cerrado`.
- Columnas nuevas en `tickets_soporte`: `asignado_a` (FK), `cerrado_por` (FK). `perit` se conserva como texto histórico.
- Login con **fallback defensivo**: si la tabla `usuarios` no existe o está vacía, sigue aceptando `admin`/`admin123` (para que producción no se caiga si la migración no se aplicó).
- Pantallas nuevas: `roles.php`, `usuarios.php`, `resueltos.php`.

### 2. Filtros del panel admin

- Combobox buscable para **Estatus** y **Asignado a** (con teclado: ↑/↓/Enter/Escape).
- Date range picker propio (sin librerías) con un solo calendario popover:
  - Click 1 = fecha inicio, click 2 = fecha fin (cierra popover y filtra).
  - Presets: Hoy, Esta semana, Semana pasada, Este mes, 30 días, **Ver todos**.
  - Default: **semana actual** (lunes-domingo, calculado server-side en `America/Mexico_City`).
  - "Limpiar" → resetea a "Ver todos" (sin filtro de fecha).
- Filtros combinables: estatus + asignado + fecha (independientes).
- PRG con flash messages en sesión para mensajes de error/éxito.

### 3. Paginado server-side

- 50 tickets por página, tanto en `admin.php` como en `resueltos.php`.
- `contarTicketsFiltrados()` y `contarTicketsResueltos()` en `funciones.php`.
- Las funciones `obtenerTicketsFiltrados` y `obtenerTicketsResueltos` aceptan `limit`/`offset`.
- Barra de paginación con ventana deslizante ±4 páginas + ellipsis, preserva filtros en query string.
- Responsive (en móvil se centra y reduce tamaño de botones). Se oculta al imprimir.

### 4. Reparación de encoding (mojibake)

Los datos históricos estaban **doble-encodeados** (latin1 contra columna UTF-8 → `é` se guardaba como `Ã©`). Script de reparación:

- `database/reparar_encoding_tickets.php`
- Detecta filas con bytes `C3 83` (Ã) o `C3 82` (Â) vía `CAST(col AS BINARY) LIKE BINARY` (porque `utf8mb4_general_ci` trata `Ã` = `A` y matchea todo).
- Repara con `CONVERT(CAST(CONVERT(col USING latin1) AS BINARY) USING utf8mb4)`.
- Idempotente: re-ejecutar no hace nada la segunda vez.
- **Ya ejecutado en BD local**: 2,911 filas-columna reparadas (tsol: 307, tarea: 586, tpro: 433, coment: 629, perit: 956).

### 5. Migración perit → usuarios

Los tickets cerrados antes de la migración tenían `perit` (texto) pero `cerrado_por = NULL` y `asignado_a = NULL`, así no filtraban por ingeniero. Script:

- `database/migrar_perit_a_usuarios.php`
- Matchea cada `perit` único contra `usuarios.nombre_completo` (case-insensitive).
- Mapeo manual para typos conocidos (e.g. "Jaqueline" sin c → id=8 "Jacqueline").
- Setea `cerrado_por` y `asignado_a` en los tickets matcheados.
- **Ya ejecutado en BD local**: 2,099 tickets migrados a su ingeniero. 77 sin match (perit = "Servicio Social", "Israel García Rodriguez", "-- Elige una Opción --" — sin usuario correspondiente).

### 6. Restauración de la card de éxito en index.php

Al registrar ticket desde el formulario público, se muestra una card con logo ISSEMyM, número de reporte, botones "Imprimir reporte" e "Inicio". Copiada del repo original.

### 7. Validación server-side de extensión

`index.php` valida que `ext` sea entero ≥ 0 (regex `^\d+$`) antes de insertar. La BD espera INT en la columna `text`; si llegaba texto, el INSERT fallaba.

---

## Estado de los archivos

### Modificados

- `tickets/index.php` — validación de extensión + card de éxito post-registro.
- `tickets/login.php` — login contra BD con fallback hardcodeado defensivo.
- `tickets/includes/auth.php` — `usuarioActual()`, `requerirRol()`, `esAdministrador()`.
- `tickets/includes/funciones.php` — CRUD de roles/usuarios, historial, paginación, contadores.
- `tickets/admin.php` — combobox buscable, DRP, paginado, default "semana actual".
- `tickets/resueltos.php` — combobox ingeniero, DRP, paginado, default "semana actual".
- `tickets/reporte.php` — firma del técnico por lookup, historial del ticket.
- `tickets/assets/css/panel.css` — estilos del panel, combobox, DRP, paginación.
- `tickets/config/db.php` — DSN con `charset=utf8mb4`, `emulate_prepares=true`.

### Nuevos

- `tickets/database/migracion_01_usuarios_roles_historial.sql` — schema de migración.
- `tickets/database/reparar_encoding_tickets.php` — repara mojibake.
- `tickets/database/migrar_perit_a_usuarios.php` — liga perit histórico a FK.
- `tickets/roles.php`, `tickets/usuarios.php`, `tickets/resueltos.php`.

### Sin tocar (restricciones)

- `tickets/logout.php`, `tickets/router.php`, `tickets/impresion.js`, `tickets/forms/contact.php`, `deploy/nginx-tickets.conf`.

---

## Decisiones que hay que respetar

1. **Estados**: solo A (Abierto), B (En atención), C (Cerrado). No hay 'Pendiente'.
2. **`perit` se conserva como texto** histórico aunque exista `cerrado_por` FK. No borrar la columna.
3. **Admin y Jefe de Informática tienen los mismos permisos** (ven todo). Ingeniero solo tickets.
4. **Roles seed no se eliminan**. Usuario admin seed no se puede desactivar a sí mismo.
5. **No se puede dejar el sistema sin un Administrador o Jefe activo** (validación en `desactivarUsuario`).
6. **Ingeniero solo puede cerrar como él mismo** (el `select` de técnico se bloquea en su propio ID).
7. **DSN siempre con `charset=utf8mb4`**. Si se quita, los inserts nuevos se guardan doble-encodeados otra vez.
8. **`emulate_prepares=true`** es obligatorio mientras las columnas `perit`/`coment` sigan en `utf8mb3_spanish_ci`. Sin eso, MySQL 8 tira "Conversion from collation impossible" al bindear strings.
9. **Default de fecha = semana actual** (lunes-domingo). "Ver todos" / "Limpiar" = sin filtro.
10. **Paginado 50/página**. Si subes a 100+ puede pesar mucho para el cliente conservador.

---

## Cómo ejecutar los scripts de `database/`

Siempre desde la carpeta `tickets/`:

```bash
cd C:\Users\Santoro\dev\Soportetickets\tickets

# Reparación de encoding (dry-run primero, luego aplicar)
C:\xampp\php\php.exe database\reparar_encoding_tickets.php --dry-run
C:\xampp\php\php.exe database\reparar_encoding_tickets.php

# Migración perit → usuarios
C:\xampp\php\php.exe database\migrar_perit_a_usuarios.php --dry-run
C:\xampp\php\php.exe database\migrar_perit_a_usuarios.php
```

Ambos son idempotentes: se pueden re-ejecutar sin riesgo.

**En producción (Linux con PHP instalado)**: mismo comando pero con `php` en vez de la ruta completa.

---

## Backups en BD local

Tras ejecutar los scripts, quedaron estas tablas de respaldo (se pueden borrar con `DROP TABLE` desde phpMyAdmin cuando se confirme que todo funciona):

- `tickets_soporte_backup_encoding_20260724_222353` — antes de reparar encoding.
- `tickets_soporte_backup_perit_20260724_231234` — antes de migrar perit.

Para revertir una migración:
```sql
DROP TABLE tickets_soporte;
RENAME TABLE tickets_soporte_backup_perit_20260724_231234 TO tickets_soporte;
```

---

## Lo que falta / pendientes conocidos

- **77 tickets sin ingeniero**: 72 con `perit="Servicio Social"`, 4 con "Israel García Rodriguez", 1 con "-- Elige una Opción --". No se pueden filtrar por ingeniero. Para migrarlos, crear esos usuarios en `usuarios.php` y re-correr `migrar_perit_a_usuarios.php`.
- **Commit pendiente**: el usuario prefiere probar localmente antes de commitear. No mergear `dev` → `main` hasta que el usuario lo confirme.
- **`config/db.php` en producción**: las credenciales locales (`alan`/`0000`) **NO se commitean** al GitHub público. La versión commiteada tiene `root`/vacío.

---

## Credenciales

- **Local**: `admin` / `admin` (tras aplicar la migración; bcrypt en BD).
- **Pre-migración / fallback**: `admin` / `admin123` (hardcodeado en `login.php`).
- **Ingenieros seed**: ver tabla `usuarios` (Joaquín, Francisco Javier, Oscar, Arturo, Giovanni, Francisco Angeles, Jacqueline).

---

## Estructura de la BD (post-migración)

```
tickets_soporte
  id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater,
  perit (texto histórico, NO borrar),
  asignado_a (FK usuarios.id),
  cerrado_por (FK usuarios.id)

roles
  id, nombre, descripcion, es_seed, created_at

usuarios
  id, usuario, password_hash, nombre_completo, rol_id (FK), activo, es_seed, created_at, updated_at

tickets_historial
  id, ticket_id (FK CASCADE), usuario_id (FK SET NULL), accion, comentario, fecha
```

---

## Cómo retomar el proyecto

1. **Lee este archivo** completo.
2. **Revisa `README.md`** para setup local.
3. **Aplica la migración** `database/migracion_01_usuarios_roles_historial.sql` si la BD está limpia.
4. **Corre los scripts de reparación** si los datos históricos tienen mojibake o FKs vacíos.
5. **Abre `admin.php`** y prueba: login → filtros → paginación → cierre de ticket.
6. **Si algo se rompe**: revisa los backups en la BD y la lista de "Decisiones que hay que respetar".