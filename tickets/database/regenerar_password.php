<?php
/**
 * Resetea el password de usuarios con un hash sha256 que el polyfill de
 * compat.php SÍ puede verificar en PHP 5.2 sobre Windows (donde crypt()
 * no soporta bcrypt, CRYPT_BLOWFISH = 0).
 *
 * USO (desde línea de comandos, NO desde el navegador):
 *
 *  1) Resetear TODOS los usuarios con passwords aleatorios generados
 *     (recomendado para reseteo inicial):
 *
 *     php database/regenerar_password.php --all --auto
 *
 *     Genera un password temporal único de 14 chars alfanuméricos para
 *     cada usuario, lo hashea con sha256, actualiza la BD, y al final
 *     imprime una tabla [usuario | password_temporal] para que la guardes
 *     y se la comuniques a cada persona (por canal seguro, idealmente
 *     en persona o por teléfono — no por chat/email).
 *
 *  2) Resetear un usuario concreto:
 *
 *     php database/regenerar_password.php <usuario> <nuevo_password>
 *
 *  3) Listar usuarios sin modificar:
 *
 *     php database/regenerar_password.php --list
 *
 *  4) Resetear varios desde un archivo (formato: usuario=password por línea):
 *
 *     php database/regenerar_password.php --from archivo.txt
 *
 * BORRAR este script una vez que termines el reseteo — permite cambiar
 * passwords sin autenticación.
 */

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Este script solo se ejecuta desde la linea de comandos:\n";
    echo "  php database/regenerar_password.php --all --auto\n";
    echo "  php database/regenerar_password.php <usuario> <nuevo_password>\n";
    echo "  php database/regenerar_password.php --list\n";
    echo "  php database/regenerar_password.php --from archivo.txt\n";
    exit;
}

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../compat.php';

echo "=== Regenerar passwords de usuarios ===\n";
echo "PHP " . phpversion() . " | SAPI " . PHP_SAPI . "\n\n";

// Genera un password aleatorio alfanumérico de 14 chars (sin caracteres
// que se confundan al leer: sin 0/O, 1/l/I, sin comillas ni backslash).
function _gen_pass_temporal($long = 14) {
    $charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $long; $i++) {
        $out .= $charset[mt_rand(0, strlen($charset) - 1)];
    }
    return $out;
}

// ---------- Modo --list ----------
if (isset($argv[1]) && $argv[1] === '--list') {
    $filas = $pdo->query("SELECT id, usuario, nombre_completo, LEFT(password_hash, 4) AS prefijo, activo FROM usuarios ORDER BY id")->fetchAll();
    if (empty($filas)) {
        echo "No hay usuarios en la tabla.\n";
        exit;
    }
    echo str_pad('id', 4) . str_pad('usuario', 22) . str_pad('nombre_completo', 35) . str_pad('formato', 10) . "activo\n";
    echo str_repeat('-', 90) . "\n";
    foreach ($filas as $f) {
        $pref = $f['prefijo'];
        if (strpos($pref, '$2') === 0) $fmt = 'bcrypt';
        elseif ($pref === '$sha') $fmt = 'sha256';
        elseif ($pref === '' || $pref === null) $fmt = 'VACIO';
        else $fmt = 'desconocido';
        echo str_pad($f['id'], 4)
           . str_pad($f['usuario'], 22)
           . str_pad($f['nombre_completo'], 35)
           . str_pad($fmt, 10)
           . (intval($f['activo']) === 1 ? 'SI' : 'no') . "\n";
    }
    exit;
}

// ---------- Modo --all --auto ----------
if (isset($argv[1]) && $argv[1] === '--all' && isset($argv[2]) && $argv[2] === '--auto') {
    $filas = $pdo->query("SELECT id, usuario, nombre_completo FROM usuarios ORDER BY id")->fetchAll();
    if (empty($filas)) {
        echo "No hay usuarios en la tabla.\n";
        exit;
    }
    echo "Se van a resetear " . count($filas) . " usuarios con passwords aleatorios temporales.\n";
    echo "Confirmar? [s/N]: ";
    $line = trim(fgets(STDIN));
    if ($line !== 's' && $line !== 'S' && $line !== 'si' && $line !== 'SI' && $line !== 'y' && $line !== 'Y') {
        echo "Cancelado. No se modifico nada.\n";
        exit;
    }
    echo "\n";
    echo str_pad('id', 4) . str_pad('usuario', 22) . str_pad('nombre_completo', 35) . "password_temporal\n";
    echo str_repeat('-', 95) . "\n";
    $resultados = array();
    foreach ($filas as $f) {
        $pass = _gen_pass_temporal();
        $hash = sha256_password_hash($pass);
        $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute(array($hash, $f['id']));
        $resultados[] = array('usuario' => $f['usuario'], 'pass' => $pass, 'nombre' => $f['nombre_completo']);
        echo str_pad($f['id'], 4) . str_pad($f['usuario'], 22) . str_pad($f['nombre_completo'], 35) . $pass . "\n";
    }
    // Guardar copia en archivo para no perderlos si se cierra la consola
    $archivoSalida = dirname(__FILE__) . '/_passwords_reseteados_' . date('Ymd_His') . '.txt';
    $contenido = "Passwords reseteados el " . date('Y-m-d H:i:s') . "\n";
    $contenido .= "GENERADOS POR database/regenerar_password.php\n\n";
    $contenido .= str_pad('usuario', 22) . str_pad('nombre_completo', 35) . "password_temporal\n";
    $contenido .= str_repeat('-', 95) . "\n";
    foreach ($resultados as $r) {
        $contenido .= str_pad($r['usuario'], 22) . str_pad($r['nombre'], 35) . $r['pass'] . "\n";
    }
    @file_put_contents($archivoSalida, $contenido);
    echo "\nResumen: " . count($resultados) . " usuarios reseteados.\n";
    echo "Copia guardada en: $archivoSalida\n";
    echo "\nIMPORTANTE:\n";
    echo "  1. Comunica cada password a su usuario por canal SEGURO (en persona, telefono).\n";
    echo "  2. Pideles que cambien su password al primer inicio de sesion.\n";
    echo "  3. Borra el archivo _passwords_reseteados_*.txt y este script cuando termines.\n";
    exit;
}

// ---------- Modo --from archivo ----------
if (isset($argv[1]) && $argv[1] === '--from' && isset($argv[2])) {
    $archivo = $argv[2];
    if (!file_exists($archivo)) {
        echo "ERROR: No existe el archivo $archivo\n";
        exit(1);
    }
    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (empty($lineas)) {
        echo "ERROR: Archivo vacio.\n";
        exit(1);
    }
    echo "Se van a resetear " . count($lineas) . " usuarios desde $archivo\n";
    echo "Confirmar? [s/N]: ";
    $line = trim(fgets(STDIN));
    if ($line !== 's' && $line !== 'S' && $line !== 'si' && $line !== 'SI' && $line !== 'y' && $line !== 'Y') {
        echo "Cancelado. No se modifico nada.\n";
        exit;
    }
    echo "\n";
    $ok = 0; $skipped = 0;
    foreach ($lineas as $i => $linea) {
        // Formato: usuario=password
        if (strpos($linea, '=') === false) {
            echo "SKIP linea " . ($i + 1) . " (sin =): " . htmlspecialchars($linea) . "\n";
            $skipped++;
            continue;
        }
        list($u, $p) = explode('=', $linea, 2);
        $u = trim($u);
        $p = trim($p);
        if ($u === '' || $p === '') {
            echo "SKIP linea " . ($i + 1) . " (vacio): $linea\n";
            $skipped++;
            continue;
        }
        $hash = sha256_password_hash($p);
        $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE usuario = ?");
        $stmt->execute(array($hash, $u));
        $af = $stmt->rowCount();
        if ($af > 0) {
            echo "OK  $u  -> actualizado\n";
            $ok++;
        } else {
            echo "SKIP $u  -> no existe o no se actualizo\n";
            $skipped++;
        }
    }
    echo "\nResumen: $ok actualizados, $skipped saltados.\n";
    exit;
}

// ---------- Modo individual: <usuario> <password> ----------
if (isset($argv[1]) && isset($argv[2]) && strpos($argv[1], '--') !== 0) {
    $usuario = $argv[1];
    $nuevoPass = $argv[2];

    if (strlen($nuevoPass) < 4) {
        echo "ERROR: El password debe tener al menos 4 caracteres.\n";
        exit(1);
    }
    $stmt = $pdo->prepare("SELECT id, nombre_completo FROM usuarios WHERE usuario = ?");
    $stmt->execute(array($usuario));
    $fila = $stmt->fetch();
    if (!$fila) {
        echo "ERROR: No existe un usuario con usuario='" . $usuario . "'\n";
        exit(1);
    }
    echo "Reseteando password de:\n";
    echo "  id        : " . $fila['id'] . "\n";
    echo "  usuario   : " . $usuario . "\n";
    echo "  nombre    : " . $fila['nombre_completo'] . "\n";
    echo "  nuevo pass: " . str_repeat('*', strlen($nuevoPass)) . " ({$nuevoPass})\n\n";
    echo "Confirmar? [s/N]: ";
    $line = trim(fgets(STDIN));
    if ($line !== 's' && $line !== 'S' && $line !== 'si' && $line !== 'SI' && $line !== 'y' && $line !== 'Y') {
        echo "Cancelado. No se modifico nada.\n";
        exit;
    }
    $hash = sha256_password_hash($nuevoPass);
    $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE usuario = ?");
    $stmt->execute(array($hash, $usuario));
    $afectadas = $stmt->rowCount();
    if ($afectadas > 0) {
        echo "OK. Password actualizado.\n";
    } else {
        echo "WARN: No se actualizo ninguna fila.\n";
    }
    exit;
}

// ---------- Ayuda ----------
echo "Uso:\n";
echo "  php database/regenerar_password.php --all --auto\n";
echo "      Resetea TODOS los usuarios con passwords aleatorios y los muestra.\n";
echo "  php database/regenerar_password.php <usuario> <nuevo_password>\n";
echo "      Resetea un usuario concreto.\n";
echo "  php database/regenerar_password.php --from archivo.txt\n";
echo "      Resetea varios desde un archivo (formato: usuario=password por linea).\n";
echo "  php database/regenerar_password.php --list\n";
echo "      Lista usuarios sin modificar nada.\n";
exit(1);