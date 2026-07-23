-- ============================================================
-- Base de datos local para el sistema de tickets de soporte técnico
-- Basado en la estructura heredada del proyecto Soporte (legacy)
-- Compatible con MySQL 5.7+ / MariaDB 10.x / MySQL 8.x
-- ============================================================

-- Crear la base de datos (mismo nombre usado en el legacy: configs.php -> $dbnombre = "ticket")
CREATE DATABASE IF NOT EXISTS ticket
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ticket;

-- Tabla principal de tickets, con los mismos nombres de columnas del legacy
-- para mantener compatibilidad con los scripts PHP existentes.
CREATE TABLE IF NOT EXISTS tickets_soporte (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    tsol      VARCHAR(150)  NOT NULL        COMMENT 'Solicitante',
    text      VARCHAR(50)   NOT NULL        COMMENT 'Extensión telefónica',
    tpiso     VARCHAR(50)   NOT NULL        COMMENT 'Piso',
    tarea     VARCHAR(100)  NOT NULL        COMMENT 'Área',
    tpro      TEXT          NOT NULL        COMMENT 'Descripción del problema',
    estatus   CHAR(1)       NOT NULL DEFAULT 'A' COMMENT 'A = Activo/Abierto, C = Cerrado',
    fecha     DATETIME      NOT NULL        COMMENT 'Fecha de apertura del ticket',
    fechater  DATETIME      NULL            COMMENT 'Fecha de cierre del ticket',
    coment    TEXT          NULL            COMMENT 'Comentarios de cierre / diagnóstico',
    perit     VARCHAR(150)  NULL            COMMENT 'Persona que atendió el ticket',

    INDEX idx_estatus (estatus),
    INDEX idx_fecha (fecha)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Tickets de soporte técnico (misma estructura del sistema legacy)';

-- Registros de ejemplo para pruebas locales
INSERT INTO tickets_soporte (tsol, text, tpiso, tarea, tpro, estatus, fecha) VALUES
(
    'Juan Pérez',
    '4520',
    'Piso 3',
    'Recursos Humanos',
    'La computadora no enciende después de la actualización de Windows.',
    'A',
    NOW()
),
(
    'María López',
    '4480',
    'Piso 2',
    'Contabilidad',
    'Impresora compartida no responde y muestra error de conexión de red.',
    'A',
    DATE_SUB(NOW(), INTERVAL 2 HOUR)
),
(
    'Carlos Ramírez',
    '4600',
    'Planta Baja',
    'Archivo',
    'Solicito instalación de Office en equipo nuevo.',
    'C',
    DATE_SUB(NOW(), INTERVAL 1 DAY)
);

UPDATE tickets_soporte
SET fechater = NOW(),
    coment = 'Se instaló Office 365 y se configuró la cuenta corporativa.',
    perit = 'Francisco Javier Díaz Ruiz'
WHERE tsol = 'Carlos Ramírez' AND estatus = 'C';
