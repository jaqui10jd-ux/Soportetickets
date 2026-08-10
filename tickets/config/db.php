<?php
/**
 * Configuración de conexión a la base de datos.
 * Sistema de tickets de soporte técnico del ISSEMyM.
 *
 * IMPORTANTE — producción (AppServ 2008, PHP 5.2.6):
 *   El servidor NO tiene cargada la extensión `pdo_mysql`, pero SÍ tiene
 *   `mysqli`. Por eso usamos MysqliPdo (un shim que reimplementa la API de
 *   PDO sobre mysqli — ver includes/mysqli_pdo_shim.php). El resto del
 *   código del proyecto sigue usando la API de PDO (prepare/execute/fetch)
 *   contra la variable global `$pdo`; ese nombre se mantiene por compat.
 */

// ------------------------------------------------------------------
// Configuración de conexión - CAMBIAR EN PRODUCCIÓN
// ------------------------------------------------------------------
// Las constantes leen de variables de entorno si están definidas (para
// Docker / otros entornos) y caen a los valores locales si no.
// En PHP 5.2 no existe el operador ?: (Elvis), por eso usamos un helper
// que devuelve el valor del env o el default cuando está vacío/indefinido.
function _db_env_default($name, $fallback) {
    $val = getenv($name);
    if ($val === false || $val === '') {
        return $fallback;
    }
    return $val;
}
define('DB_HOST',    _db_env_default('DB_HOST',    'localhost'));
define('DB_NAME',    _db_env_default('DB_NAME',    'ticket'));
define('DB_USER',    _db_env_default('DB_USER',    'root'));
define('DB_PASS',    _db_env_default('DB_PASS',    'Cm1t0luc4!'));
define('DB_CHARSET', _db_env_default('DB_CHARSET', 'utf8mb4'));

// Cargar el shim que reimplementa la API de PDO sobre mysqli.
require_once dirname(__FILE__) . '/../includes/mysqli_pdo_shim.php';

try {
    $pdo = new MysqliPdo(DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET);
} catch (PDOException $e) {
    error_log('Error de conexión a la base de datos: ' . $e->getMessage());
    // Diagnóstico temporal: escribe el error real a un archivo log en la
    // carpeta del proyecto. Borrar este bloque una vez resuelto.
    $logPath = dirname(__FILE__) . '/_db_error.log';
    $msg = date('Y-m-d H:i:s') . ' — ' . $e->getMessage()
         . ' | HOST=' . DB_HOST . ' | DB=' . DB_NAME . ' | USER=' . DB_USER
         . ' | CHARSET=' . DB_CHARSET . "\n";
    @file_put_contents($logPath, $msg, FILE_APPEND);
    die('No se pudo conectar a la base de datos. Intente más tarde.');
}