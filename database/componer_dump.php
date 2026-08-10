<?php
/**
 * Lee un dump SQL exportado por phpMyAdmin/mysqldump, reemplaza los charsets
 * que el servidor de producción no reconoce (utf8mb3, utf8mb4*) y lo guarda
 * como un archivo .sql nuevo listo para importar en phpMyAdmin de producción.
 *
 * No toca ninguna base de datos. Solo reescribe el archivo.
 *
 * Uso:
 *   php database/componer_dump.php <entrada.sql> <salida.sql>
 */

if ($argc < 3) {
    fwrite(STDERR, "Uso: php comporner_dump.php <entrada.sql> <salida.sql>\n");
    exit(1);
}

$in  = $argv[1];
$out = $argv[2];

if (!is_file($in)) {
    fwrite(STDERR, "No existe el archivo de entrada: $in\n");
    exit(1);
}

$sql = file_get_contents($in);
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer: $in\n");
    exit(1);
}

$tamOriginal = strlen($sql);

// Reemplazos de compatibilidad para servidores antiguos sin utf8mb3/utf8mb4.
// Orden importante: utf8mb4_0900_ai_ci antes que utf8mb4 (que es el catch-all).
$reemplazos = [
    'utf8mb4_0900_ai_ci' => 'utf8_unicode_ci',
    'utf8mb4_unicode_ci' => 'utf8_unicode_ci',
    'utf8mb4_spanish_ci' => 'utf8_spanish_ci',
    'utf8mb4_general_ci' => 'utf8_general_ci',
    'utf8mb4'            => 'utf8',
    'utf8mb3_spanish_ci' => 'utf8_spanish_ci',
    'utf8mb3'            => 'utf8',
];

// Reemplazos para servidores sin DATETIME DEFAULT CURRENT_TIMESTAMP (MySQL < 5.6.5).
// Se quitan DEFAULT y ON UPDATE; la app pasa NOW() explícito en los INSERTs.
$reemplazosDatetime = [
    ' NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP' => ' NOT NULL',
    ' NOT NULL DEFAULT CURRENT_TIMESTAMP'                              => ' NOT NULL',
    ' NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'     => ' NULL',
    ' NULL DEFAULT CURRENT_TIMESTAMP'                                 => ' NULL',
    ' DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'          => '',
    ' DEFAULT CURRENT_TIMESTAMP'                                      => '',
];

$conteo = [];
foreach ($reemplazos as $busca => $reemplaza) {
    $n = substr_count($sql, $busca);
    if ($n > 0) {
        $sql = str_replace($busca, $reemplaza, $sql);
        $conteo[$busca] = $n;
    }
}
foreach ($reemplazosDatetime as $busca => $reemplaza) {
    $n = substr_count($sql, $busca);
    if ($n > 0) {
        $sql = str_replace($busca, $reemplaza, $sql);
        $conteo[$busca] = $n;
    }
}

$r = file_put_contents($out, $sql);
if ($r === false) {
    fwrite(STDERR, "No se pudo escribir: $out\n");
    exit(1);
}

$tamFinal = strlen($sql);

echo "=== Composición de dump ===\n";
echo "Entrada : $in  (" . number_format($tamOriginal) . " bytes)\n";
echo "Salida  : $out (" . number_format($tamFinal) . " bytes)\n\n";

echo "Reemplazos aplicados:\n";
if (empty($conteo)) {
    echo "  (ninguno)\n";
} else {
    foreach ($conteo as $k => $n) {
        $destino = $reemplazos[$k] ?? ($reemplazosDatetime[$k] ?? '');
        echo "  " . substr($k, 0, 60) . " -> " . substr($destino, 0, 40) . " : $n ocurrencias\n";
    }
}

echo "\nListo. Importa '$out' en phpMyAdmin de producción.\n";