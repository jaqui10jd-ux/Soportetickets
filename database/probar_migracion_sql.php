<?php
/**
 * Prueba el script migracion_01_completa.sql contra una BD de prueba limpia
 * que simula producción (tickets_soporte en MyISAM, sin tablas nuevas).
 *
 * Crea la BD `ticket_test_migracion`, ejecuta el script completo,
 * imprime el estado resultante, y al final deja la BD para inspección
 * (no la borra — el usuario puede hacerlo manualmente).
 */

$host = 'localhost';
$user = 'alan';
$pass = '0000';

// Conexión sin BD para poder crearla
$mysqli = new mysqli($host, $user, $pass);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Conexion fallida: " . $mysqli->connect_error . "\n");
    exit(1);
}

echo "Creando BD de prueba ticket_test_migracion...\n";
$mysqli->query("DROP DATABASE IF EXISTS ticket_test_migracion");
$mysqli->query("CREATE DATABASE ticket_test_migracion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db('ticket_test_migracion');

// Simular tabla legacy en MyISAM con un par de tickets
echo "Simulando tabla legacy tickets_soporte en MyISAM...\n";
$mysqli->query("CREATE TABLE tickets_soporte (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tsol VARCHAR(150) NOT NULL,
  text VARCHAR(50) NOT NULL,
  tpiso VARCHAR(50) NOT NULL,
  tarea VARCHAR(100) NOT NULL,
  tpro TEXT NOT NULL,
  estatus CHAR(1) NOT NULL DEFAULT 'A',
  fecha DATETIME NOT NULL,
  fechater DATETIME NULL,
  coment TEXT NULL,
  perit VARCHAR(150) NULL,
  INDEX idx_estatus (estatus),
  INDEX idx_fecha (fecha)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("INSERT INTO tickets_soporte (tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit) VALUES
  ('Juan Prueba', '4520', 'Piso 3', 'RRHH', 'Impresora no responde', 'C', NOW(), NOW(), 'Reparada', 'Francisco Javier Díaz Ruiz'),
  ('Maria Prueba', '4480', 'Piso 2', 'Contabilidad', 'Equipo no enciende', 'A', NOW(), NULL, NULL, NULL)");

echo "Tabla legacy creada (MyISAM).\n\n";

// Leer el script SQL
$sqlFile = __DIR__ . '/migracion_01_completa.sql';
$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer $sqlFile\n");
    exit(1);
}

// Cambiar el USE ticket; del script por USE ticket_test_migracion;
$sql = preg_replace('/^USE\s+ticket\s*;/m', 'USE ticket_test_migracion;', $sql);

echo "Ejecutando migracion_01_completa.sql (con USE ticket_test_migracion)...\n\n";

// Parsear el SQL respetando DELIMITER (directiva del CLI/phpMyAdmin).
// Dividimos en statements y ejecutamos uno por uno.
function parsearSqlConDelimiter(string $sql): array {
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\r\n|\n/', $sql);

    foreach ($lines as $line) {
        // Detectar cambio de DELIMITER
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            // Cerrar statement pendiente si hay
            $buffer = trim($buffer);
            if ($buffer !== '') {
                $statements[] = $buffer;
                $buffer = '';
            }
            $delimiter = $m[1];
            continue;
        }

        $buffer .= $line . "\n";

        // Si la línea termina con el delimiter actual, cerrar statement
        $trimmedLine = trim($line);
        if ($trimmedLine !== '' && substr($trimmedLine, -strlen($delimiter)) === $delimiter) {
            // Quitar el delimiter del final del buffer
            $buffer = substr($buffer, 0, -strlen($delimiter) - 1); // -1 por el \n
            $buffer = trim($buffer);
            if ($buffer !== '') {
                $statements[] = $buffer;
            }
            $buffer = '';
        }
    }
    $buffer = trim($buffer);
    if ($buffer !== '') {
        $statements[] = $buffer;
    }
    return $statements;
}

$statements = parsearSqlConDelimiter($sql);
echo "Total de statements a ejecutar: " . count($statements) . "\n";

$okCount = 0;
$errCount = 0;
foreach ($statements as $i => $stmt) {
    $firstLine = strtok($stmt, "\n");
    $preview = substr(trim($firstLine), 0, 70);
    try {
        $r = $mysqli->query($stmt);
        if ($r === false) {
            throw new Exception($mysqli->error);
        }
        $okCount++;
    } catch (Throwable $e) {
        $errCount++;
        fwrite(STDERR, sprintf("[%d] ERROR: %s\n", $i + 1, $e->getMessage()));
        fwrite(STDERR, sprintf("     Statement: %s\n", $preview));
    }
}
echo "Ejecutados: $okCount OK, $errCount errores\n\n";

if ($errCount > 0) {
    fwrite(STDERR, "Migracion tuvo errores. Abortando verificaciones.\n");
    exit(1);
}

echo "=== Migracion ejecutada sin errores ===\n\n";

// Verificaciones
echo "Tablas en ticket_test_migracion:\n";
$res = $mysqli->query("SHOW TABLES");
while ($r = $res->fetch_row()) { echo "  - $r[0]\n"; }

echo "\nEngine de tickets_soporte (debe ser InnoDB):\n";
$r = $mysqli->query("SHOW TABLE STATUS WHERE Name='tickets_soporte'")->fetch_assoc();
echo "  Engine: " . $r['Engine'] . "\n";

echo "\nColumnas de tickets_soporte:\n";
$res = $mysqli->query("SHOW COLUMNS FROM tickets_soporte");
while ($r = $res->fetch_assoc()) { echo "  - " . $r['Field'] . " (" . $r['Type'] . ")\n"; }

echo "\nRoles:\n";
$res = $mysqli->query("SELECT id, nombre, es_seed FROM roles ORDER BY id");
while ($r = $res->fetch_assoc()) {
    echo "  - {$r['id']} | {$r['nombre']}" . ((int)$r['es_seed'] === 1 ? ' (seed)' : '') . "\n";
}

echo "\nUsuarios:\n";
$res = $mysqli->query("SELECT u.id, u.usuario, u.nombre_completo, r.nombre AS rol, u.activo, u.es_seed
                       FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id ORDER BY u.id");
while ($r = $res->fetch_assoc()) {
    echo "  - {$r['id']} | {$r['usuario']} | {$r['nombre_completo']} | rol={$r['rol']} | activo={$r['activo']}" . ((int)$r['es_seed'] === 1 ? ' (seed)' : '') . "\n";
}

echo "\nFKs y constraints en tickets_soporte:\n";
$res = $mysqli->query("SELECT CONSTRAINT_NAME, CONSTRAINT_TYPE FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                       WHERE TABLE_SCHEMA='ticket_test_migracion' AND TABLE_NAME='tickets_soporte'");
while ($r = $res->fetch_assoc()) {
    echo "  - {$r['CONSTRAINT_NAME']} ({$r['CONSTRAINT_TYPE']})\n";
}

// Verificar que password_verify funciona con los hashes del script
echo "\nVerificando passwords con password_verify():\n";
$res = $mysqli->query("SELECT usuario, password_hash FROM usuarios ORDER BY id");
$expected = [
    'admin' => 'admin',
    'francisco.diaz' => 'issemym2026',
    'francisco.angeles' => 'issemym2026',
    'giovanni.sanjuan' => 'issemym2026',
    'arturo.tapia' => 'issemym2026',
    'joaquin.camacho' => 'issemym2026',
    'oscar.valdez' => 'issemym2026',
    'jacqueline.damian' => 'issemym2026',
];
$ok = 0; $fail = 0;
while ($r = $res->fetch_assoc()) {
    $usuario = $r['usuario'];
    $hash = $r['password_hash'];
    $passEsperada = $expected[$usuario] ?? '';
    $verificado = password_verify($passEsperada, $hash);
    echo "  - $usuario / '$passEsperada': " . ($verificado ? 'OK' : 'FALLO') . "\n";
    if ($verificado) $ok++; else $fail++;
}
echo "Total: $ok OK, $fail fallos\n";

$mysqli->close();
echo "\nListo. BD de prueba ticket_test_migracion queda disponible.\n";
echo "Para borrarla:  DROP DATABASE ticket_test_migracion;\n";