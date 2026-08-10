<?php
/**
 * Aplica `migracion_01_completa.sql` contra la BD configurada en tickets/config/db.php.
 *
 * Es útil cuando phpMyAdmin "importa" el SQL pero los registros no aparecen en la
 * BD deseada, porque el SQL tiene `USE ticket;` al inicio y redirige todo a otra BD.
 * Este script ignora el `USE` del SQL y ejecuta todo contra la BD de db.php.
 *
 * Idempotente: el SQL usa CREATE TABLE IF NOT EXISTS, ADD COLUMN IF NOT EXISTS,
 * y ON DUPLICATE KEY UPDATE en los seeds.
 *
 * Uso:  php database/aplicar_migracion_01_completa.php
 */

require __DIR__ . '/../tickets/config/db.php';

$sqlFile = __DIR__ . '/migracion_01_completa.sql';
$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer $sqlFile\n");
    exit(1);
}

// Quitar el `USE ticket;` del SQL; la BD ya está seleccionada por el DSN de PDO.
$sql = preg_replace('/^\s*USE\s+\w+\s*;/im', '-- (USE omitido, ya seleccionado por db.php)', $sql);

echo "Aplicando migracion_01_completa.sql a la base '" . DB_NAME . "'...\n\n";

// Parsear respetando DELIMITER (directiva del CLI/phpMyAdmin para PROCEDUREs).
function parsearSqlConDelimiter(string $sql): array {
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\r\n|\n/', $sql);

    foreach ($lines as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            $buffer = trim($buffer);
            if ($buffer !== '') {
                $statements[] = $buffer;
                $buffer = '';
            }
            $delimiter = $m[1];
            continue;
        }

        $buffer .= $line . "\n";

        $trimmedLine = trim($line);
        if ($trimmedLine !== '' && substr($trimmedLine, -strlen($delimiter)) === $delimiter) {
            $buffer = substr($buffer, 0, -strlen($delimiter) - 1);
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
echo "Total de statements a ejecutar: " . count($statements) . "\n\n";

$okCount = 0;
$errCount = 0;
foreach ($statements as $i => $stmt) {
    $firstLine = strtok($stmt, "\n");
    $preview = substr(trim($firstLine), 0, 80);
    try {
        $pdo->exec($stmt);
        $okCount++;
        echo "[OK] " . $preview . "\n";
    } catch (Throwable $e) {
        $errCount++;
        fwrite(STDERR, sprintf("[%d] ERROR: %s\n", $i + 1, $e->getMessage()));
        fwrite(STDERR, sprintf("     Statement: %s\n", $preview));
    }
}

echo "\nEjecutados: $okCount OK, $errCount errores\n\n";

echo "=== Verificación ===\n";
echo "Roles:\n";
foreach ($pdo->query('SELECT id, nombre, es_seed FROM roles ORDER BY id') as $r) {
    echo "  - {$r['id']} | {$r['nombre']}" . ((int)$r['es_seed'] === 1 ? ' (seed)' : '') . "\n";
}
echo "Usuarios:\n";
foreach ($pdo->query("SELECT u.id, u.usuario, u.nombre_completo, r.nombre AS rol, u.activo, u.es_seed
                      FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id ORDER BY u.id") as $u) {
    echo "  - {$u['id']} | {$u['usuario']} | {$u['nombre_completo']} | rol={$u['rol']} | activo={$u['activo']}" . ((int)$u['es_seed'] === 1 ? ' (seed)' : '') . "\n";
}

if ($errCount > 0) {
    fwrite(STDERR, "\nHubo errores. Revisa arriba.\n");
    exit(1);
}
echo "\nMigración aplicada correctamente.\n";