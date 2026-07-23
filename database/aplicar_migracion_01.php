<?php
/**
 * Aplica la migración 01 (roles, usuarios, tickets_historial, columnas nuevas
 * en tickets_soporte) usando PDO contra la BD local `ticket`.
 *
 * Es idempotente: se puede ejecutar varias veces sin romper.
 *
 * Detalle de producción: si `tickets_soporte` es MyISAM (legacy), intenta
 * convertirla a InnoDB. Si la conversión falla, se agregan las columnas pero
 * se omiten las FK (la app funciona sin FKs, solo pierde integridad referencial).
 *
 * Uso:  php database/aplicar_migracion_01.php
 */

require __DIR__ . '/../tickets/config/db.php';

echo "Aplicando migración 01 a la base de datos '" . DB_NAME . "'...\n\n";

try {
    // 1) Tabla roles (InnoDB)
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
      id INT AUTO_INCREMENT PRIMARY KEY,
      nombre VARCHAR(50) NOT NULL UNIQUE,
      descripcion VARCHAR(255) NULL,
      es_seed TINYINT(1) NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[OK] Tabla roles\n";

    // 2) Tabla usuarios (InnoDB)
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
      id INT AUTO_INCREMENT PRIMARY KEY,
      usuario VARCHAR(50) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      nombre_completo VARCHAR(150) NOT NULL,
      rol_id INT NOT NULL,
      activo TINYINT(1) NOT NULL DEFAULT 1,
      es_seed TINYINT(1) NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id),
      INDEX idx_usuarios_rol (rol_id),
      INDEX idx_usuarios_activo (activo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "[OK] Tabla usuarios\n";

    // 3) Verificar engine de tickets_soporte. Si es MyISAM, convertir a InnoDB.
    $engineTS = $pdo->query("SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES
                              WHERE TABLE_SCHEMA='" . DB_NAME . "' AND TABLE_NAME='tickets_soporte'")
                    ->fetchColumn();
    echo "[INFO] Engine tickets_soporte: $engineTS\n";

    if (strtoupper($engineTS) === 'MYISAM') {
        try {
            $pdo->exec('ALTER TABLE tickets_soporte ENGINE=InnoDB');
            echo "[OK] tickets_soporte convertida a InnoDB\n";
            $engineTS = 'InnoDB';
        } catch (Throwable $convEx) {
            echo "[WARN] No se pudo convertir tickets_soporte a InnoDB: " . $convEx->getMessage() . "\n";
            echo "[WARN] Se omitirán las FK sobre tickets_soporte (las columnas se agregan igual).\n";
            $engineTS = 'MyISAM';
        }
    }

    // 4) Tabla tickets_historial (InnoDB). Si tickets_soporte es InnoDB, le ponemos FK.
    if (strtoupper($engineTS) === 'INNODB') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tickets_historial (
          id INT AUTO_INCREMENT PRIMARY KEY,
          ticket_id INT NOT NULL,
          usuario_id INT NULL,
          accion VARCHAR(30) NOT NULL,
          comentario TEXT NULL,
          fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          CONSTRAINT fk_hist_ticket FOREIGN KEY (ticket_id) REFERENCES tickets_soporte(id) ON DELETE CASCADE,
          CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
          INDEX idx_hist_ticket (ticket_id),
          INDEX idx_hist_fecha (fecha)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        echo "[OK] Tabla tickets_historial (con FK a tickets_soporte)\n";
    } else {
        // Sin FK a tickets_soporte porque es MyISAM
        $pdo->exec("CREATE TABLE IF NOT EXISTS tickets_historial (
          id INT AUTO_INCREMENT PRIMARY KEY,
          ticket_id INT NOT NULL,
          usuario_id INT NULL,
          accion VARCHAR(30) NOT NULL,
          comentario TEXT NULL,
          fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_hist_ticket (ticket_id),
          INDEX idx_hist_fecha (fecha)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        echo "[OK] Tabla tickets_historial (SIN FK a tickets_soporte — MyISAM)\n";
    }

    // 5) ALTER tickets_soporte: agregar columnas nuevas si no existen
    $cols = $pdo->query('SHOW COLUMNS FROM tickets_soporte')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('asignado_a', $cols, true)) {
        $pdo->exec('ALTER TABLE tickets_soporte ADD COLUMN asignado_a INT NULL');
        echo "[OK] Columna asignado_a agregada a tickets_soporte\n";
    } else {
        echo "[SKIP] Columna asignado_a ya existe\n";
    }
    if (!in_array('cerrado_por', $cols, true)) {
        $pdo->exec('ALTER TABLE tickets_soporte ADD COLUMN cerrado_por INT NULL');
        echo "[OK] Columna cerrado_por agregada a tickets_soporte\n";
    } else {
        echo "[SKIP] Columna cerrado_por ya existe\n";
    }

    // 6) FKs e index sobre tickets_soporte (solo si es InnoDB)
    if (strtoupper($engineTS) === 'INNODB') {
        $constraints = $pdo->query("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                                    WHERE TABLE_SCHEMA='" . DB_NAME . "' AND TABLE_NAME='tickets_soporte'")
                          ->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('fk_tickets_asignado', $constraints, true)) {
            $pdo->exec('ALTER TABLE tickets_soporte ADD CONSTRAINT fk_tickets_asignado FOREIGN KEY (asignado_a) REFERENCES usuarios(id) ON DELETE SET NULL');
            echo "[OK] FK fk_tickets_asignado agregada\n";
        } else {
            echo "[SKIP] FK fk_tickets_asignado ya existe\n";
        }
        if (!in_array('fk_tickets_cerrado', $constraints, true)) {
            $pdo->exec('ALTER TABLE tickets_soporte ADD CONSTRAINT fk_tickets_cerrado FOREIGN KEY (cerrado_por) REFERENCES usuarios(id) ON DELETE SET NULL');
            echo "[OK] FK fk_tickets_cerrado agregada\n";
        } else {
            echo "[SKIP] FK fk_tickets_cerrado ya existe\n";
        }
        $indexes = $pdo->query('SHOW INDEX FROM tickets_soporte')->fetchAll(PDO::FETCH_COLUMN, 2);
        if (!in_array('idx_tickets_asignado', $indexes, true)) {
            $pdo->exec('ALTER TABLE tickets_soporte ADD INDEX idx_tickets_asignado (asignado_a)');
            echo "[OK] Index idx_tickets_asignado agregado\n";
        } else {
            echo "[SKIP] Index idx_tickets_asignado ya existe\n";
        }
    } else {
        echo "[WARN] Saltándose FKs e index sobre tickets_soporte (engine MyISAM)\n";
    }

    // 7) Seed de roles
    $stmt = $pdo->prepare('INSERT INTO roles (nombre, descripcion, es_seed)
                          VALUES (?, ?, 1)
                          ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), es_seed = 1');
    $stmt->execute(['Administrador', 'Acceso total: roles, usuarios, tickets, reportes']);
    $stmt->execute(['Jefe de Informática', 'Acceso total como el Administrador']);
    $stmt->execute(['Ingeniero', 'Atiende y cierra tickets. No gestiona usuarios ni roles.']);
    echo "[OK] Seed de 3 roles (idempotente)\n";

    // 8) Seed admin
    $hash = password_hash('admin', PASSWORD_BCRYPT);
    $adminRolId = (int) $pdo->query("SELECT id FROM roles WHERE nombre='Administrador' LIMIT 1")->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
                           VALUES (?, ?, ?, ?, 1, 1)
                           ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), nombre_completo=VALUES(nombre_completo), rol_id=VALUES(rol_id), activo=1, es_seed=1');
    $stmt->execute(['admin', $hash, 'Administrador del Sistema', $adminRolId]);
    echo "[OK] Seed admin (password='admin', hash bcrypt)\n";

    echo "\n=== Migración completada ===\n";
    echo "Roles:\n";
    foreach ($pdo->query('SELECT id, nombre, es_seed FROM roles ORDER BY id') as $r) {
        echo "  - {$r['id']} | {$r['nombre']}" . ((int)$r['es_seed'] === 1 ? ' (seed)' : '') . "\n";
    }
    echo "Usuarios:\n";
    foreach ($pdo->query("SELECT u.id, u.usuario, u.nombre_completo, r.nombre AS rol, u.activo, u.es_seed
                          FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id ORDER BY u.id") as $u) {
        echo "  - {$u['id']} | {$u['usuario']} | {$u['nombre_completo']} | rol={$u['rol']} | activo={$u['activo']}" . ((int)$u['es_seed'] === 1 ? ' (seed)' : '') . "\n";
    }
    echo "Columnas tickets_soporte: ";
    echo implode(', ', $pdo->query('SHOW COLUMNS FROM tickets_soporte')->fetchAll(PDO::FETCH_COLUMN));
    echo "\n";

} catch (Throwable $e) {
    fwrite(STDERR, "\n[ERROR] " . $e->getMessage() . "\n");
    fwrite(STDERR, "Traza: " . $e->getTraceAsString() . "\n");
    exit(1);
}