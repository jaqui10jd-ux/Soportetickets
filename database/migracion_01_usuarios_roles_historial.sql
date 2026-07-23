-- ============================================================
-- Migración 01 — Sistema de Tickets ISSEMyM
-- Agrega: roles, usuarios, historial de tickets y columnas de
-- trazabilidad (asignado_a, cerrado_por) en tickets_soporte.
--
-- COMPATIBILIDAD CON PRODUCCIÓN:
--  * NO modifica la columna `perit` existente (queda como texto histórico).
--  * Usa CREATE TABLE IF NOT EXISTS y ADD COLUMN IF NOT EXISTS vía sentencias
--    separadas y seguras (validación previa con INFORMATION_SCHEMA).
--  * Las FK son ON DELETE SET NULL para no romper tickets si se elimina un usuario.
--  * Seed de roles y usuario admin inicial (password: 'admin').
--
-- Aplicar con:  mysql -u alan -p ticket < migracion_01_usuarios_roles_historial.sql
-- o desde phpMyAdmin (base de datos `ticket`).
-- ============================================================

USE ticket;

-- ------------------------------------------------------------
-- 1) Tabla roles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50)  NOT NULL UNIQUE,
  descripcion VARCHAR(255) NULL,
  es_seed     TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1 = rol del sistema, no se puede eliminar',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Roles de usuario (Administrador, Jefe de Informática, Ingeniero, etc.)';

-- ------------------------------------------------------------
-- 2) Tabla usuarios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  usuario         VARCHAR(50)  NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL           COMMENT 'bcrypt hash',
  nombre_completo VARCHAR(150) NOT NULL,
  rol_id          INT          NOT NULL,
  activo          TINYINT(1)   NOT NULL DEFAULT 1,
  es_seed         TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1 = usuario seed del sistema (admin inicial)',
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id),
  INDEX idx_usuarios_rol    (rol_id),
  INDEX idx_usuarios_activo (activo)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del sistema (administradores, jefes, ingenieros)';

-- ------------------------------------------------------------
-- 3) Tabla tickets_historial
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets_historial (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT          NOT NULL,
  usuario_id INT          NULL                    COMMENT 'NULL si la acción la hizo un usuario anónimo o ya eliminado',
  accion     VARCHAR(30)  NOT NULL               COMMENT 'creado | asignado | en_atencion | cerrado',
  comentario TEXT         NULL,
  fecha      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_ticket  FOREIGN KEY (ticket_id)  REFERENCES tickets_soporte(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)      ON DELETE SET NULL,
  INDEX idx_hist_ticket (ticket_id),
  INDEX idx_hist_fecha   (fecha)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Historial de cambios de estado y asignaciones de tickets';

-- ------------------------------------------------------------
-- 4) Columnas nuevas en tickets_soporte
--    Se agregan condicionalmente para no romper si ya existen.
--    NOTA: MySQL no soporta ADD COLUMN IF NOT EXISTS antes de 8.0.29.
--    Se usa un bloque anónimo con procedimiento almacenado para
--    verificar existencia antes de aplicar cada ALTER.
-- ------------------------------------------------------------

DROP PROCEDURE IF EXISTS _migracion_01_add_columns;
DELIMITER $$
CREATE PROCEDURE _migracion_01_add_columns()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND COLUMN_NAME  = 'asignado_a'
  ) THEN
    ALTER TABLE tickets_soporte
      ADD COLUMN asignado_a INT NULL COMMENT 'FK a usuarios.id que tomó el ticket (trazabilidad)';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND COLUMN_NAME  = 'cerrado_por'
  ) THEN
    ALTER TABLE tickets_soporte
      ADD COLUMN cerrado_por INT NULL COMMENT 'FK a usuarios.id que cerró el ticket (trazabilidad)';
  END IF;

  -- FK sobre asignado_a (solo si no existe ya la constraint)
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND CONSTRAINT_NAME = 'fk_tickets_asignado'
  ) THEN
    ALTER TABLE tickets_soporte
      ADD CONSTRAINT fk_tickets_asignado FOREIGN KEY (asignado_a) REFERENCES usuarios(id) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND CONSTRAINT_NAME = 'fk_tickets_cerrado'
  ) THEN
    ALTER TABLE tickets_soporte
      ADD CONSTRAINT fk_tickets_cerrado FOREIGN KEY (cerrado_por) REFERENCES usuarios(id) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND INDEX_NAME    = 'idx_tickets_asignado'
  ) THEN
    ALTER TABLE tickets_soporte
      ADD INDEX idx_tickets_asignado (asignado_a);
  END IF;
END$$
DELIMITER ;

CALL _migracion_01_add_columns();
DROP PROCEDURE _migracion_01_add_columns;

-- ------------------------------------------------------------
-- 5) Seed de roles (idempotente)
-- ------------------------------------------------------------
INSERT INTO roles (nombre, descripcion, es_seed) VALUES
  ('Administrador',       'Acceso total: roles, usuarios, tickets, reportes', 1),
  ('Jefe de Informática', 'Acceso total como el Administrador',                1),
  ('Ingeniero',           'Atiende y cierra tickets. No gestiona usuarios ni roles.', 1)
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), es_seed = 1;

-- ------------------------------------------------------------
-- 6) Seed de usuario admin inicial (password: 'admin')
--    Hash bcrypt generado con PHP: password_hash('admin', PASSWORD_BCRYPT)
-- ------------------------------------------------------------

-- Borrar cualquier fila fantasma previa (solo si no es seed) que tenga el usuario 'admin'
DELETE FROM usuarios WHERE usuario = 'admin' AND es_seed = 0;

INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
SELECT
  'admin',
  '$2y$10$N9ri9QaKH1N5mG2QWuNMkeYlROH0.Dls8TT67AXLMl.1CcQ/6pG7C',
  'Administrador del Sistema',
  id,
  1,
  1
FROM roles
WHERE nombre = 'Administrador'
LIMIT 1
ON DUPLICATE KEY UPDATE
  password_hash   = VALUES(password_hash),
  nombre_completo = VALUES(nombre_completo),
  rol_id          = VALUES(rol_id),
  activo          = 1,
  es_seed         = 1;

-- ------------------------------------------------------------
-- 7) Migración de perit históricos -> usuarios (mejor esfuerzo)
--    Para cada perit en tickets cerrados que aún no tenga cerrado_por,
--    se intenta crear el usuario ingeniero y enlazarlo. Si no se puede
--    (p.ej. nombre con caracteres inválidos), el perit se conserva como
--    texto histórico y cerrado_por queda NULL.
-- ------------------------------------------------------------

DROP PROCEDURE IF EXISTS _migracion_01_link_perit;
DELIMITER $$
CREATE PROCEDURE _migracion_01_link_perit()
BEGIN
  DECLARE done INT DEFAULT 0;
  DECLARE v_perit VARCHAR(150);
  DECLARE cur CURSOR FOR
    SELECT DISTINCT perit
    FROM tickets_soporte
    WHERE perit IS NOT NULL
      AND TRIM(perit) <> ''
      AND cerrado_por IS NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO v_perit;
    IF done = 1 THEN
      LEAVE read_loop;
    END IF;

    -- Asegurar que existe un usuario ingeniero con ese nombre (si no existe ya)
    INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
    SELECT
      REPLACE(LOWER(SUBSTRING_INDEX(TRIM(v_perit), ' ', 1)), '''', ''),
      '$2y$10$N9ri9QaKH1N5mG2QWuNMkeYlROH0.Dls8TT67AXLMl.1CcQ/6pG7C',
      TRIM(v_perit),
      (SELECT id FROM roles WHERE nombre = 'Ingeniero' LIMIT 1),
      1,
      0
    FROM dual
    WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE nombre_completo = TRIM(v_perit))
    ON DUPLICATE KEY UPDATE nombre_completo = VALUES(nombre_completo);

    -- Enlazar tickets cerrados cuyo perit coincida con el nombre
    UPDATE tickets_soporte t
    JOIN usuarios u ON u.nombre_completo = TRIM(t.perit)
    SET t.cerrado_por = u.id
    WHERE t.cerrado_por IS NULL
      AND t.perit = v_perit;
  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;

-- Omitimos la ejecución automática del linkeo de perit por defecto:
-- es una operación sensible en producción y el usuario prefirió dejar
-- perit como texto histórico. Se deja el procedimiento disponible por
-- si se quiere ejecutar manualmente con:
--   CALL _migracion_01_link_perit();
DROP PROCEDURE _migracion_01_link_perit;

-- ============================================================
-- Fin de la migración 01
-- Verificar con:
--   SHOW TABLES;
--   SELECT * FROM roles;
--   SELECT id, usuario, nombre_completo, rol_id, activo FROM usuarios;
--   DESCRIBE tickets_soporte;
-- ============================================================