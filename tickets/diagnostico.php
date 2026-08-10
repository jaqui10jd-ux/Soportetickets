<?php
/**
 * Diagnóstico de conexión para PHP 5.2.6 + MySQL.
 *
 * Sube este archivo a F:\AppServ\www\Soporte\diagnostico.php
 * y ábrelo en el navegador: http://localhost/Soporte/diagnostico.php
 *
 * Muestra en pantalla la versión de PHP, drivers PDO disponibles,
 * extensiones MySQL cargadas, y prueba la conexión a la BD usando el
 * mismo shim (MysqliPdo) que usa el resto del sistema, reportando el
 * error exacto si falla.
 *
 * BORRAR este archivo cuando termines el diagnóstico — expone info sensible.
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='utf-8'>";
echo "<title>Diagnóstico Soporte</title>";
echo "<style>body{font-family:Consolas,monospace;padding:20px;background:#f4f4f4;color:#222;line-height:1.4}";
echo "h2{border-bottom:2px solid #149ddd;padding-bottom:4px;margin-top:30px;color:#149ddd}";
echo "table{border-collapse:collapse;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.1)}";
echo "td,th{border:1px solid #ddd;padding:6px 12px;text-align:left}";
echo "th{background:#149ddd;color:#fff}";
echo ".ok{color:#198754;font-weight:bold}.err{color:#dc3545;font-weight:bold}";
echo ".warn{color:#f0ad4e;font-weight:bold}pre{background:#fff;padding:10px;border:1px solid #ddd;overflow:auto}</style>";
echo "</head><body>";

echo "<h1>Diagnóstico de Soporte</h1>";

// ---------- 1. PHP ----------
echo "<h2>1. PHP</h2>";
echo "<table>";
echo "<tr><th>Versión PHP</th><td>" . phpversion() . "</td></tr>";
echo "<tr><th>SAPI</th><td>" . php_sapi_name() . "</td></tr>";
echo "<tr><th>php.ini cargado</th><td>" . (get_cfg_var('cfg_file_path') ? get_cfg_var('cfg_file_path') : php_ini_loaded_file()) . "</td></tr>";
echo "<tr><th>error_log</th><td>" . ini_get('error_log') . "</td></tr>";
echo "<tr><th>display_errors</th><td>" . ini_get('display_errors') . "</td></tr>";
echo "</table>";

// ---------- 2. Extensiones relevantes ----------
echo "<h2>2. Extensiones relevantes</h2>";
echo "<table><tr><th>Extensión</th><th>Cargada</th></tr>";
$exts = array('pdo', 'pdo_mysql', 'mysql', 'mysqli', 'mbstring', 'hash');
foreach ($exts as $e) {
    $cargada = extension_loaded($e);
    echo "<tr><td>$e</td><td class='" . ($cargada ? 'ok' : 'err') . "'>" . ($cargada ? 'SÍ' : 'NO') . "</td></tr>";
}
echo "</table>";

// ---------- 3. Drivers PDO ----------
echo "<h2>3. Drivers PDO disponibles</h2>";
if (extension_loaded('pdo')) {
    $drivers = PDO::getAvailableDrivers();
    if (empty($drivers)) {
        echo "<p class='err'>No hay drivers PDO cargados. Falta php_pdo_mysql.dll en php.ini.</p>";
    } else {
        echo "<ul>";
        foreach ($drivers as $d) {
            $cls = ($d === 'mysql') ? 'ok' : 'warn';
            echo "<li class='$cls'>$d</li>";
        }
        echo "</ul>";
        if (!in_array('mysql', $drivers)) {
            echo "<p class='warn'>El driver <strong>mysql</strong> NO está cargado en PDO. Por eso usamos el shim <code>MysqliPdo</code> (que usa la extensión <code>mysqli</code>, que SÍ está cargada).</p>";
        }
    }
} else {
    echo "<p class='err'>La extensión PDO no está cargada. El shim lanza PDOException que no existiría.</p>";
}

// ---------- 4. Credenciales de db.php ----------
echo "<h2>4. Credenciales leídas de config/db.php</h2>";
$dbFile = dirname(__FILE__) . '/config/db.php';
if (!file_exists($dbFile)) {
    echo "<p class='err'>No existe config/db.php en " . dirname(__FILE__) . "/config/</p>";
} else {
    $src = file_get_contents($dbFile);
    echo "<table>";
    $campos = array('DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_CHARSET');
    foreach ($campos as $c) {
        if (preg_match("/define\\s*\\(\\s*'" . $c . "'\\s*,\\s*_db_env_default\\(\\s*'" . $c . "'\\s*,\\s*'([^']*)'\\s*\\)\\s*\\)/", $src, $m)) {
            $val = $m[1];
            if ($c === 'DB_PASS') {
                $val = str_repeat('*', strlen($val));
            }
            echo "<tr><th>$c</th><td>" . htmlspecialchars($val) . "</td></tr>";
        } else {
            echo "<tr><th>$c</th><td class='err'>no encontrado en db.php</td></tr>";
        }
    }
    echo "</table>";
}

// ---------- 5. Prueba real de conexión con el shim ----------
echo "<h2>5. Prueba de conexión con MysqliPdo (shim)</h2>";

function diag_env_default($name, $fallback) {
    $val = getenv($name);
    if ($val === false || $val === '') return $fallback;
    return $val;
}
$host    = diag_env_default('DB_HOST',    'localhost');
$dbname  = diag_env_default('DB_NAME',    'ticket');
$user    = diag_env_default('DB_USER',    'root');
$pass    = diag_env_default('DB_PASS',    'Cm1t0luc4!');
$charset = diag_env_default('DB_CHARSET', 'utf8mb4');

echo "<p>Probando con: host=" . htmlspecialchars($host) . " db=" . htmlspecialchars($dbname) . " user=" . htmlspecialchars($user) . " charset=" . htmlspecialchars($charset) . "</p>";

if (!extension_loaded('mysqli')) {
    echo "<p class='err'>No se puede probar: falta la extensión <code>mysqli</code> (la que usa el shim).</p>";
} else {
    $shimFile = dirname(__FILE__) . '/includes/mysqli_pdo_shim.php';
    if (!file_exists($shimFile)) {
        echo "<p class='err'>Falta el archivo <code>includes/mysqli_pdo_shim.php</code>. Súbelo a la carpeta del proyecto.</p>";
    } else {
        require_once $shimFile;
        try {
            $start = microtime(true);
            $pdo = new MysqliPdo($host, $dbname, $user, $pass, $charset);
            $elapsed = round((microtime(true) - $start) * 1000, 2);
            echo "<p class='ok'>Conexión OK con MysqliPdo en $elapsed ms</p>";

            // Versión MySQL
            $v = $pdo->query('SELECT VERSION()')->fetchColumn();
            echo "<p>Versión MySQL: <strong>" . htmlspecialchars($v) . "</strong></p>";

            // Charset de la conexión
            $cs = $pdo->query("SELECT CHARSET('a')")->fetchColumn();
            echo "<p>Charset de la conexión: <strong>" . htmlspecialchars($cs) . "</strong></p>";

            // Listar bases de datos
            echo "<h3>Bases de datos accesibles</h3>";
            $dbs = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
            echo "<ul>";
            foreach ($dbs as $d) {
                $cls = ($d === $dbname) ? 'ok' : '';
                echo "<li class='$cls'>" . htmlspecialchars($d) . ($d === $dbname ? ' &larr; la que usamos' : '') . "</li>";
            }
            echo "</ul>";

            // Verificar que la BD tiene las tablas esperadas
            echo "<h3>Tablas en `$dbname`</h3>";
            try {
                $tablas = $pdo->query("SHOW TABLES FROM `$dbname`")->fetchAll(PDO::FETCH_COLUMN);
                echo "<ul>";
                foreach ($tablas as $t) {
                    echo "<li>" . htmlspecialchars($t) . "</li>";
                }
                echo "</ul>";
            } catch (Exception $e) {
                echo "<p class='err'>No se pudo listar tablas: " . htmlspecialchars($e->getMessage()) . "</p>";
            }

            // Verificar tabla usuarios
            echo "<h3>Conteo rápido de tablas clave</h3>";
            foreach (array('tickets_soporte', 'usuarios', 'roles') as $t) {
                try {
                    $n = (int) $pdo->query("SELECT COUNT(*) FROM `$dbname`.`$t`")->fetchColumn();
                    echo "<p>$t: <strong>$n</strong> filas</p>";
                } catch (Exception $e) {
                    echo "<p class='err'>$t: NO existe o no se puede leer — " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            }

            // Listar usuarios y formato de hash
            echo "<h3>Usuarios y formato de password_hash</h3>";
            try {
                $filas = $pdo->query("SELECT id, usuario, nombre_completo, LEFT(password_hash, 4) AS prefijo, activo FROM `$dbname`.usuarios ORDER BY id")->fetchAll();
                echo "<table><tr><th>id</th><th>usuario</th><th>nombre</th><th>formato hash</th><th>activo</th></tr>";
                foreach ($filas as $f) {
                    $pref = $f['prefijo'];
                    $fmt = '<span class="warn">desconocido: ' . htmlspecialchars($pref) . '</span>';
                    if (strpos($pref, '$2') === 0) $fmt = '<span class="err">bcrypt</span> (requiere CRYPT_BLOWFISH — ver sección 7)';
                    if ($pref === '$sha') $fmt = '<span class="ok">sha256</span> (nuestro polyfill)';
                    if ($f['prefijo'] === '' || $f['prefijo'] === null) $fmt = '<span class="err">vacío</span>';
                    echo "<tr><td>" . htmlspecialchars($f['id']) . "</td>"
                       . "<td>" . htmlspecialchars($f['usuario']) . "</td>"
                       . "<td>" . htmlspecialchars($f['nombre_completo']) . "</td>"
                       . "<td>$fmt</td>"
                       . "<td>" . (intval($f['activo']) === 1 ? 'SÍ' : 'no') . "</td></tr>";
                }
                echo "</table>";
            } catch (Exception $e) {
                echo "<p class='err'>No se pudo listar usuarios: " . htmlspecialchars($e->getMessage()) . "</p>";
            }

        } catch (Exception $e) {
            echo "<p class='err'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";

            echo "<h3>Interpretación</h3>";
            $msg = $e->getMessage();
            if (strpos($msg, 'Unknown charset') !== false || strpos($msg, 'utf8mb4') !== false || strpos($msg, 'Unknown character set') !== false) {
                echo "<p class='warn'>Tu MySQL no soporta <code>utf8mb4</code>. Cambia DB_CHARSET a <code>utf8</code> en config/db.php (el shim ya cae a utf8 automáticamente, pero mejor declararlo).</p>";
            } elseif (strpos($msg, 'Access denied') !== false) {
                echo "<p class='warn'>Usuario/contraseña incorrectos, o el usuario no tiene permisos para conectarse desde localhost.</p>";
            } elseif (strpos($msg, 'Unknown database') !== false) {
                echo "<p class='warn'>La base de datos <code>" . htmlspecialchars($dbname) . "</code> no existe. Revisa el nombre en config/db.php.</p>";
            } elseif (strpos($msg, 'No connection could be made') !== false || strpos($msg, 'Connection refused') !== false || strpos($msg, 'Can\'t connect') !== false) {
                echo "<p class='warn'>No se pudo conectar al host MySQL. Verifica que MySQL esté corriendo y que DB_HOST sea correcto.</p>";
            } else {
                echo "<p class='warn'>Revisa el mensaje de error arriba.</p>";
            }
        }

        // Prueba alterna con utf8 si utf8mb4 falló
        if ($charset !== 'utf8') {
            echo "<h3>Prueba alterna con charset=utf8</h3>";
            try {
                $pdo2 = new MysqliPdo($host, $dbname, $user, $pass, 'utf8');
                echo "<p class='ok'>Con utf8 también conecta.</p>";
            } catch (Exception $e) {
                echo "<p class='err'>También falla con utf8: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
}

// ---------- 6. Prueba de escritura de archivo ----------
echo "<h2>6. Prueba de escritura en la carpeta</h2>";
$testFile = dirname(__FILE__) . '/_diagnostico_test.txt';
$w = @file_put_contents($testFile, "test " . date('Y-m-d H:i:s'));
if ($w === false) {
    echo "<p class='err'>No se puede escribir en " . htmlspecialchars(dirname(__FILE__)) . ". Revisa permisos de la carpeta.</p>";
} else {
    echo "<p class='ok'>Escritura OK. (archivo de prueba creado, bórralo manualmente)</p>";
    @unlink($testFile);
}

// ---------- 7. Soporte bcrypt (CLAVE para usuarios existentes) ----------
echo "<h2>7. Soporte bcrypt (¿funcionan los usuarios existentes?)</h2>";
echo "<p>Si los usuarios existentes tienen hashes <code>\$2y\$...</code> (bcrypt), el polyfill de <code>compat.php</code> solo puede verificarlos si PHP soporta <code>CRYPT_BLOWFISH</code>. En PHP 5.2 sobre Windows, casi nunca funciona. Si la prueba abajo falla, los usuarios actuales no podrán iniciar sesión y hay que resetear sus passwords (ver <code>database/regenerar_password.php</code>).</p>";

require_once dirname(__FILE__) . '/compat.php';

echo "<table>";
$cbDefined = defined('CRYPT_BLOWFISH');
echo "<tr><th>CRYPT_BLOWFISH definido</th><td class='" . ($cbDefined ? 'ok' : 'err') . "'>" . ($cbDefined ? 'SÍ (=' . CRYPT_BLOWFISH . ')' : 'NO') . "</td></tr>";

// Prueba directa con crypt()
$testSalt = '$2y$07$usesomesillystringfore';
$testCrypt = crypt('test123', $testSalt);
$testCryptOk = (strpos($testCrypt, '$2y$') === 0) && ($testCrypt !== $testSalt) && ($testCrypt !== '*0') && ($testCrypt !== '*1');
echo "<tr><th>crypt() con salt bcrypt</th><td class='" . ($testCryptOk ? 'ok' : 'err') . "'>" . ($testCryptOk ? 'SÍ — ' . htmlspecialchars(substr($testCrypt, 0, 30)) . '...' : 'NO — devuelve: ' . htmlspecialchars($testCrypt)) . "</td></tr>";

// Prueba con password_verify (polyfill) contra hash conocido de 'test123'
$knownHash = '$2y$07$zaRw2/BuD/Szr7Y7p4j6XuYG7.nJUKERugbHhAXNRmlFL0I/lIS.u';
$pvOk = password_verify('test123', $knownHash);
echo "<tr><th>password_verify('test123', bcrypt-known)</th><td class='" . ($pvOk ? 'ok' : 'err') . "'>" . ($pvOk ? 'SÍ — bcrypt verifica' : 'NO — bcrypt NO verifica') . "</td></tr>";

// Prueba con sha256 (nuestro polyfill)
$shaHash = password_hash('test123', PASSWORD_BCRYPT);
$pvShaOk = password_verify('test123', $shaHash);
echo "<tr><th>password_verify('test123', sha256-polyfill)</th><td class='" . ($pvShaOk ? 'ok' : 'err') . "'>" . ($pvShaOk ? 'SÍ — sha256 verifica (' . htmlspecialchars(substr($shaHash, 0, 20)) . '...)' : 'NO') . "</td></tr>";
echo "</table>";

if ($pvOk) {
    echo "<p class='ok'>Usuarios existentes con bcrypt SÍ podrán iniciar sesión. No necesitas resetear passwords.</p>";
} else {
    echo "<p class='err'>Usuarios existentes con bcrypt NO podrán iniciar sesión. Tienes dos opciones:</p>";
    echo "<ul>";
    echo "<li><strong>Resetear passwords</strong> con <code>database/regenerar_password.php</code> (simple, recomendado si hay pocos usuarios). Genera hashes sha256 que SÍ funcionan en PHP 5.2.</li>";
    echo "<li>Pedir implementación de un <strong>verificador bcrypt puro-PHP</strong> (~500 líneas) que no dependa de <code>crypt()</code> del sistema. Solo necesario si quieres preservar los passwords actuales sin resetear.</li>";
    echo "</ul>";
}

// ---------- 8. Log de errores recientes ----------
$logPath = dirname(__FILE__) . '/config/_db_error.log';
echo "<h2>8. Últimos errores de conexión (config/_db_error.log)</h2>";
if (file_exists($logPath)) {
    $contenido = file_get_contents($logPath);
    $ultimas5 = implode("\n", array_slice(explode("\n", trim($contenido)), -5));
    echo "<pre>" . htmlspecialchars($ultimas5) . "</pre>";
} else {
    echo "<p>No hay log de errores previos (probablemente todo va bien).</p>";
}

echo "<hr><p style='color:#888;margin-top:30px'>Diagnóstico completado en " . date('Y-m-d H:i:s') . "<br>";
echo "<strong>BORRA este archivo (diagnostico.php) cuando termines — expone credenciales y configuración.</strong></p>";

echo "</body></html>";