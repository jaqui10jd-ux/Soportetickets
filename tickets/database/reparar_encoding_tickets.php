<?php
/**
 * Reparación de encoding (mojibake) en tickets_soporte.
 *
 * PROBLEMA:
 *   Los datos antiguos se insertaron con conexión latin1 contra una columna
 *   utf8mb3/utf8mb4, produciendo doble codificación UTF-8 (mojibake).
 *   Ejemplo: 'Susana Vélez' se guardó como 'Susana VÃ©lez'.
 *
 * DETECCIÓN (binaria, collation-safe):
 *   CAST(col AS BINARY) LIKE BINARY '%\xC3\x83%' (Ã) o '%\xC3\x82%' (Â).
 *   Usamos BINARY porque utf8mb4_general_ci trata 'Ã' = 'A' y matchea todo.
 *
 * REPARACIÓN:
 *   CONVERT(CAST(CONVERT(col USING latin1) AS BINARY) USING utf8mb4)
 *
 * MODO SEGURO:
 *   --dry-run    Solo reporta, no modifica.
 *   (sin flag)   Aplica el UPDATE.
 *
 * USO:
 *   php reparar_encoding_tickets.php --dry-run
 *   php reparar_encoding_tickets.php
 */

require dirname(__FILE__) . '/../config/db.php';

$columnas = array('tsol', 'tpiso', 'tarea', 'tpro', 'coment', 'perit');
$dryRun   = in_array('--dry-run', $argv, true);

echo "=== Reparación de encoding en tickets_soporte ===\n";
echo "Modo: " . ($dryRun ? "DRY-RUN (no modifica)" : "APLICAR cambios") . "\n\n";

$totalReparadas = 0;
$totalErrores   = 0;

foreach ($columnas as $col) {
    $sqlDetect = "SELECT id, $col AS valor FROM tickets_soporte
                  WHERE $col IS NOT NULL
                    AND (CAST($col AS BINARY) LIKE BINARY '%\xC3\x83%'
                      OR CAST($col AS BINARY) LIKE BINARY '%\xC3\x82%')";
    $filas = $pdo->query($sqlDetect)->fetchAll();

    if (empty($filas)) {
        echo "  $col: sin mojibake.\n";
        continue;
    }

    echo "  $col: " . count($filas) . " filas con mojibake.";

    if ($dryRun) {
        $muestra = array_slice($filas, 0, 3);
        foreach ($muestra as $f) {
            // Aplicar la misma conversión que el UPDATE, en PHP, para preview.
            // mb_convert_encoding con ISO-8859-1→UTF-8 deshace el doble-encode.
            $fixed = mb_convert_encoding($f['valor'], 'ISO-8859-1', 'UTF-8');
            echo "\n    id={$f['id']}: [{$f['valor']}] -> [$fixed]";
        }
        echo "\n";
        continue;
    }

    $sqlFix = "UPDATE tickets_soporte
               SET $col = CONVERT(CAST(CONVERT($col USING latin1) AS BINARY) USING utf8mb4)
               WHERE $col IS NOT NULL
                 AND (CAST($col AS BINARY) LIKE BINARY '%\xC3\x83%'
                   OR CAST($col AS BINARY) LIKE BINARY '%\xC3\x82%')";
    try {
        $afectadas = $pdo->exec($sqlFix);
        $totalReparadas += $afectadas;
        echo " Reparadas: $afectadas.\n";
    } catch (Exception $e) {
        $totalErrores++;
        echo " ERROR: " . $e->getMessage() . "\n";
    }
}

echo "\nResumen: filas reparadas=$totalReparadas, errores=$totalErrores\n";
if ($dryRun) {
    echo "Re-ejecuta sin --dry-run para aplicar.\n";
}