---
name: project-issemym-stack
description: Stack del sistema de tickets ISSEMyM (PHP + MySQL + Bootstrap 5) — producción legacy en PHP 5.4, dev local en XAMPP con PHP 8.2 y MySQL 8.
metadata:
  type: project
---

Sistema de tickets de soporte técnico del Depto. de Informática del Centro Médico ISSEMyM (Toluca).

**Stack dev local:**
- PHP 8.2.12 (XAMPP, `C:\xampp\php\php.exe`)
- MySQL 8.0 con PDO (`emulate_prepares = true` para evitar conflictos de collation)
- nginx 1.28.2 en `:83` + php-cgi en `127.0.0.1:9000`
- Credenciales locales: `alan`/`0000`, BD `ticket`

**Stack producción (legacy):**
- PHP 5.4 (EOL 2015)
- nginx + php-cgi en `:83` (server interno)
- Ver [[project-php54-migration]]

**Why:** El sistema ya está desplegado en un servidor interno con runtime legacy que no se puede actualizar. La dev local es moderna pero el código debe mantener compatibilidad con 5.4.

**How to apply:**
- Tabla principal `tickets_soporte` está en `utf8mb3_spanish_ci` legacy — NO borrar la columna `perit` (texto histórico), aunque existan FKs `asignado_a` y `cerrado_por` contra `usuarios`.
- DSN siempre con `charset=utf8mb4` y `emulate_prepares=true` — si se quita, los inserts nuevos se guardan doble-encodeados y MySQL 8 tira "Conversion from collation impossible" al bindear strings a `perit`/`coment`.
- Estados de ticket: solo A (Abierto), B (En atención), C (Cerrado). No hay 'Pendiente'.
- Roles seed no se eliminan. Admin/Jefe de Informática ven todo; Ingeniero solo tickets propios.
- Default de fecha en filtros = semana actual (lunes-domingo en `America/Mexico_City`); "Ver todos"/"Limpiar" = sin filtro.
- Paginado 50/página (admin.php y resueltos.php).

Ver `MEMORIA.md` (en raíz del repo) para handoff completo.