<?php
/**
 * Aplica un archivo SQL arbitrario contra la BD configurada en tickets/config/db.php.
 *
 * Útil para importar dumps exportados en local (MySQL 8.0+) a un servidor de
 * producción más antiguo que no reconoce el charset `utf8mb3` (error 1115).
 *
 * Antes de ejecutar, reemplaza:
 *   utf8mb3        -> utf8
 *   utf8mb4_0900_ai_ci -> utf8mb4_unicode_ci  (MySQL 8.0 only)
 *
 * Respeta DELIMITER (para PROCEDUREs/TRIGGERs).
 *
 * Uso:
 *   php database/aplicar_sql_generico.php <ruta/al/archivo.sql>
 *
 * Ejemplo:
 *   php database/aplicar_sql_generico.php C:\Users\Santoro\Downloads\export.sql
 */

require __DIR__ . '/../tickets/config/db.php';

if ($argc < 2) {
    fwrite(STDERR, "Uso: php aplicar_sql_generico.php <archivo.sql>\n");
    exit(1);
}
$sqlFile = $argv[1];
if (!is_file($sqlFile)) {
    fwrite(STDERR, "No existe el archivo: $sqlFile\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer $sqlFile\n");
    exit(1);
}

// Reemplazos de compatibilidad para servidores antiguos que no soportan
// utf8mb3 ni utf8mb4 (MySQL < 5.5.3 / MariaDB < 5.5). Se normaliza todo a utf8
// (3 bytes). Para datos en español no hay pérdida: acentos, ñ, ¿, ¡ funcionan.
// Se reemplaza utf8mb4_0900_ai_ci primero (MySQL 8.0 only) y después los demás.
$reemplazos = [
    'utf8mb4_0900_ai_ci'   => 'utf8_unicode_ci',
    'utf8mb4_unicode_ci'   => 'utf8_unicode_ci',
    'utf8mb4_spanish_ci'   => 'utf8_spanish_ci',
    'utf8mb4_general_ci'   => 'utf8_general_ci',
    'utf8mb4'              => 'utf8',
    'utf8mb3_spanish_ci'   => 'utf8_spanish_ci',
    'utf8mb3'              => 'utf8',
];
$sql = strtr($sql, $reemplazos);

// Quitar `USE xxx;` por la misma razón que en aplicar_migracion_01_completa.php:
// la BD ya está seleccionada por el DSN de PDO.
$sql = preg_replace('/^\s*USE\s+\w+\s*;/im', '-- (USE omitido)', $sql);

echo "Aplicando $sqlFile a la base '" . DB_NAME . "'...\n";
echo "Reemplazos: utf8mb3 -> utf8, utf8mb4 -> utf8 (servidor antiguo)\n\n";

function parsearSqlConDelimiter(string $sql): array {
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\r\n|\n/', $sql);
    foreach ($lines as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            $buffer = trim($buffer);
            if ($buffer !== '') { $statements[] = $buffer; $buffer = ''; }
            $delimiter = $m[1];
            continue;
        }
        $buffer .= $line . "\n";
        $trimmedLine = trim($line);
        if ($trimmedLine !== '' && substr($trimmedLine, -strlen($delimiter)) === $delimiter) {
            $buffer = substr($buffer, 0, -strlen($delimiter) - 1);
            $buffer = trim($buffer);
            if ($buffer !== '') { $statements[] = $buffer; }
            $buffer = '';
        }
    }
    $buffer = trim($buffer);
    if ($buffer !== '') { $statements[] = $buffer; }
    return $statements;
}

$statements = parsearSqlConDelimiter($sql);
echo "Total de statements: " . count($statements) . "\n\n";

$okCount = 0;
$errCount = 0;
foreach ($statements as $i => $stmt) {
    $preview = substr(trim(strtok($stmt, "\n")), 0, 90);
    try {
        $pdo->exec($stmt);
        $okCount++;
    } catch (Throwable $e) {
        $errCount++;
        fwrite(STDERR, sprintf("[%d] ERROR: %s\n   %s\n", $i + 1, $e->getMessage(), $preview));
    }
}

echo "\nEjecutados: $okCount OK, $errCount errores\n";
if ($errCount > 0) {
    fwrite(STDERR, "Hubo errores. Revisa arriba.\n");
    exit(1);
}
echo "Importación completada.\n";