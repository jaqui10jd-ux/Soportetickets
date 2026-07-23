-- ============================================================
-- Migración 01 — Sistema de Tickets ISSEMyM
-- Roles + Usuarios + Trazabilidad (historial + asignado_a + cerrado_por)
--
-- IMPORTACIÓN:
--   * phpMyAdmin: pestaña "Importar" → selecciona este archivo → "Continuar".
--   * CLI:        mysql -u <usuario> -p ticket < migracion_01_completa.sql
--
-- IDEMPOTENTE: se puede ejecutar varias veces sin romper nada.
-- COMPATIBLE CON PRODUCCIÓN:
--   * No toca la columna `perit` existente (queda como texto histórico).
--   * Convierte `tickets_soporte` de MyISAM a InnoDB si es necesario (solo si es MyISAM).
--   * Agrega columnas y FKs solo si no existen.
--   * Los seed de roles/usuarios usan ON DUPLICATE KEY UPDATE.
--
-- USUARIOS CREADOS:
--   admin            password: admin          (rol Administrador, seed)
--   francisco.diaz   password: issemym2026    (rol Ingeniero)
--   francisco.angeles                   "    (rol Ingeniero)
--   giovanni.sanjuan                    "    (rol Ingeniero)
--   arturo.tapia                        "    (rol Ingeniero)
--   joaquin.camacho                     "    (rol Ingeniero)
--   oscar.valdez                        "    (rol Ingeniero)
--   jacqueline.damian                   "    (rol Ingeniero)
--
-- IMPORTANTE DE SEGURIDAD: después de importar, entrar como admin/admin
-- y cambiar la password del admin desde Usuarios. Después, comunicar a
-- cada ingeniero su usuario + password inicial (issemym2026) y pedirles
-- que cambien su password (lo hace el admin desde la UI hasta que se
-- habilite el auto-cambio para ingenieros).
-- ============================================================

USE ticket;

-- ------------------------------------------------------------
-- 1) Tabla roles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50)  NOT NULL UNIQUE,
  descripcion VARCHAR(255) NULL,
  es_seed     TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1 = rol del sistema, no eliminable',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Roles de usuario';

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
  es_seed         TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1 = seed del sistema',
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id),
  INDEX idx_usuarios_rol    (rol_id),
  INDEX idx_usuarios_activo (activo)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del sistema';

-- ------------------------------------------------------------
-- 3) Convertir tickets_soporte de MyISAM a InnoDB (solo si es MyISAM)
--    Las FKs requieren InnoDB. Si la tabla ya es InnoDB, no se toca.
-- ------------------------------------------------------------

DROP PROCEDURE IF EXISTS _m01_convertir_innodb;
DELIMITER $$
CREATE PROCEDURE _m01_convertir_innodb()
BEGIN
  DECLARE v_engine VARCHAR(20) DEFAULT '';
  SELECT ENGINE INTO v_engine
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets_soporte'
    LIMIT 1;
  IF v_engine = 'MyISAM' THEN
    ALTER TABLE tickets_soporte ENGINE=InnoDB;
  END IF;
END$$
DELIMITER ;

CALL _m01_convertir_innodb();
DROP PROCEDURE _m01_convertir_innodb;

-- ------------------------------------------------------------
-- 4) Tabla tickets_historial
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets_historial (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT          NOT NULL,
  usuario_id INT          NULL                    COMMENT 'NULL si acción anónima o usuario eliminado',
  accion     VARCHAR(30)  NOT NULL                COMMENT 'creado | asignado | en_atencion | cerrado',
  comentario TEXT         NULL,
  fecha      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_ticket  FOREIGN KEY (ticket_id)  REFERENCES tickets_soporte(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)      ON DELETE SET NULL,
  INDEX idx_hist_ticket (ticket_id),
  INDEX idx_hist_fecha   (fecha)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Historial de cambios y asignaciones de tickets';

-- ------------------------------------------------------------
-- 5) Agregar columnas asignado_a y cerrado_por a tickets_soporte
--    (si no existen todavía)
-- ------------------------------------------------------------

DROP PROCEDURE IF EXISTS _m01_add_columns;
DELIMITER $$
CREATE PROCEDURE _m01_add_columns()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND COLUMN_NAME  = 'asignado_a'
  ) THEN
    ALTER TABLE tickets_soporte ADD COLUMN asignado_a INT NULL COMMENT 'FK a usuarios.id que tomó el ticket';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'tickets_soporte'
      AND COLUMN_NAME  = 'cerrado_por'
  ) THEN
    ALTER TABLE tickets_soporte ADD COLUMN cerrado_por INT NULL COMMENT 'FK a usuarios.id que cerró el ticket';
  END IF;
END$$
DELIMITER ;

CALL _m01_add_columns();
DROP PROCEDURE _m01_add_columns;

-- ------------------------------------------------------------
-- 6) Agregar FKs e index sobre las columnas nuevas (si no existen)
-- ------------------------------------------------------------

DROP PROCEDURE IF EXISTS _m01_add_fks;
DELIMITER $$
CREATE PROCEDURE _m01_add_fks()
BEGIN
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
    ALTER TABLE tickets_soporte ADD INDEX idx_tickets_asignado (asignado_a);
  END IF;
END$$
DELIMITER ;

CALL _m01_add_fks();
DROP PROCEDURE _m01_add_fks;

-- ------------------------------------------------------------
-- 7) Seed de roles (idempotente)
-- ------------------------------------------------------------
INSERT INTO roles (nombre, descripcion, es_seed) VALUES
  ('Administrador',        'Acceso total: roles, usuarios, tickets, reportes',         1),
  ('Jefe de Informática',   'Acceso total como el Administrador',                      1),
  ('Ingeniero',            'Atiende y cierra tickets. No gestiona usuarios ni roles.', 1)
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), es_seed = 1;

-- ------------------------------------------------------------
-- 8) Seed del usuario admin (password: admin, bcrypt hash)
-- ------------------------------------------------------------
INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
SELECT
  'admin',
  '$2y$10$w277TYop9wx1ApS3mJabo.sDOI5aMxaQfIm4lluXWJCcVL9Wiuds.',
  'Administrador del Sistema',
  id,
  1,
  1
FROM roles WHERE nombre = 'Administrador' LIMIT 1
ON DUPLICATE KEY UPDATE
  password_hash   = VALUES(password_hash),
  nombre_completo = VALUES(nombre_completo),
  rol_id          = VALUES(rol_id),
  activo          = 1,
  es_seed         = 1;

-- ------------------------------------------------------------
-- 9) Seed de los 7 ingenieros del departamento
--    Password inicial común: issemym2026
--    (hash bcrypt de 'issemym2026')
--    El admin debe cambiar estas passwords desde la UI después.
-- ------------------------------------------------------------

INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
SELECT
  t.usuario,
  t.password_hash,
  t.nombre_completo,
  (SELECT id FROM roles WHERE nombre = 'Ingeniero' LIMIT 1),
  1,
  1
FROM (
  SELECT 'francisco.diaz'     AS usuario, '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy' AS password_hash, 'Francisco Javier Díaz Ruiz'      AS nombre_completo
  UNION ALL SELECT 'francisco.angeles',  '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Francisco Angeles Avila'
  UNION ALL SELECT 'giovanni.sanjuan',  '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Giovanni San Juan Garduño'
  UNION ALL SELECT 'arturo.tapia',      '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Arturo Enrique Tapía Guadarrama'
  UNION ALL SELECT 'joaquin.camacho',   '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Joaquin Camacho Lira'
  UNION ALL SELECT 'oscar.valdez',      '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Oscar Valdez Alegria'
  UNION ALL SELECT 'jacqueline.damian', '$2y$10$piCUsi6oXuGZQPlqYJZrc.lxWGB3.Gu0Lxmqbob7UfwkuhD.b5gcy', 'Jacqueline Damian Pedraza'
) AS t
ON DUPLICATE KEY UPDATE
  password_hash   = VALUES(password_hash),
  nombre_completo = VALUES(nombre_completo),
  rol_id          = (SELECT id FROM roles WHERE nombre = 'Ingeniero' LIMIT 1),
  activo          = 1,
  es_seed         = 1;

-- ============================================================
-- FIN
--
-- Verificación rápida (ejecutar en phpMyAdmin después de importar):
--   SELECT * FROM roles;
--   SELECT id, usuario, nombre_completo, rol_id, activo FROM usuarios;
--   SHOW COLUMNS FROM tickets_soporte LIKE 'asignado_a';
--   SHOW COLUMNS FROM tickets_soporte LIKE 'cerrado_por';
--   SHOW TABLE STATUS WHERE Name='tickets_soporte';  -- Engine debe ser InnoDB
-- ============================================================