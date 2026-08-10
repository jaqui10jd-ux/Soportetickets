<?php
/**
 * Reset web de passwords (versión navegador de regenerar_password.php).
 *
 * USO:
 *   1. Antes de subirlo, CAMBIA el valor de TOKEN_RESET abajo por algo
 *      aleatorio (por ejemplo: 'k7s9f2...'). No lo dejes como 'cambiar'.
 *   2. Súbelo a F:\AppServ\www\Soporte\database\reset_web.php
 *   3. Ábrelo en el navegador:
 *        http://localhost/Soporte/database/reset_web.php?token=TU_TOKEN
 *      (si lo accedes desde otra máquina, cambia localhost por la IP/host)
 *   4. Resetea los passwords que necesites. Los hashes se generan con
 *      sha256_password_hash() (formato $sha256$...) que SÍ verifica en
 *      PHP 5.2 sobre Windows.
 *   5. BORRA este archivo del servidor cuando termines. Si lo dejas,
 *      cualquiera con el token podría cambiar passwords.
 *
 * Por qué existe:
 *   El prod corre PHP 5.2.6 sin acceso administrativo a la consola,
 *   entonces no podemos ejecutar regenerar_password.php (CLI) allí.
 *   Esta versión web hace lo mismo pero desde el navegador.
 */

// ============================================================
// CONFIGURA ESTO ANTES DE SUBIRLO
// ============================================================
$TOKEN_RESET = 'cambiar-esto-por-algo-aleatorio-antes-de-subir';
// ============================================================

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../compat.php';

header('Content-Type: text/html; charset=utf-8');

// Verificación de token
$tokenRecibido = isset($_GET['token']) ? $_GET['token'] : '';
if ($tokenRecibido !== $TOKEN_RESET || $TOKEN_RESET === 'cambiar-esto-por-algo-aleatorio-antes-de-subir') {
    header('HTTP/1.1 403 Forbidden');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>403</title></head><body>';
    echo '<h1>403 — Token invalido o no configurado</h1>';
    echo '<p>Edita el archivo <code>reset_web.php</code> y cambia el valor de <code>$TOKEN_RESET</code> por algo aleatorio. Luego abre con <code>?token=tu_token</code>.</p>';
    echo '</body></html>';
    exit;
}

$mensaje = '';
$error = '';
$passwords_generados = array();

// Procesar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';

    if ($accion === 'individual') {
        // Reset de un usuario concreto
        $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
        $nuevoPass = isset($_POST['nuevo_pass']) ? $_POST['nuevo_pass'] : '';
        if ($usuario === '' || $nuevoPass === '') {
            $error = 'Falta usuario o password.';
        } elseif (strlen($nuevoPass) < 4) {
            $error = 'El password debe tener al menos 4 caracteres.';
        } else {
            $hash = sha256_password_hash($nuevoPass);
            $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE usuario = ?");
            $stmt->execute(array($hash, $usuario));
            $af = $stmt->rowCount();
            if ($af > 0) {
                $mensaje = "OK. Password de <code>" . htmlspecialchars($usuario) . "</code> actualizado.";
            } else {
                $error = "No se actualizo ninguna fila. Verifica que el usuario <code>" . htmlspecialchars($usuario) . "</code> exista.";
            }
        }
    } elseif ($accion === 'todos_aleatorios') {
        // Reset de todos los usuarios con passwords aleatorios
        $filas = $pdo->query("SELECT id, usuario, nombre_completo FROM usuarios ORDER BY id")->fetchAll();
        if (empty($filas)) {
            $error = "No hay usuarios en la tabla.";
        } else {
            $charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            foreach ($filas as $f) {
                $pass = '';
                for ($i = 0; $i < 14; $i++) {
                    $pass .= $charset[mt_rand(0, strlen($charset) - 1)];
                }
                $hash = sha256_password_hash($pass);
                $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute(array($hash, $f['id']));
                $passwords_generados[] = array(
                    'id'      => $f['id'],
                    'usuario' => $f['usuario'],
                    'nombre'  => $f['nombre_completo'],
                    'pass'    => $pass,
                );
            }
            $mensaje = "OK. Se resetearon " . count($passwords_generados) . " usuarios con passwords aleatorios. Guarda la tabla de abajo y comunicasela a cada persona por canal seguro (en persona, telefono).";
        }
    }
}

// Listar usuarios para mostrar en la página
$usuarios = $pdo->query("SELECT id, usuario, nombre_completo, LEFT(password_hash, 4) AS prefijo, activo FROM usuarios ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reset passwords — Soporte ISSEMyM</title>
<style>
body { font-family: -apple-system, Segoe UI, Roboto, sans-serif; padding: 20px; max-width: 1100px; margin: 0 auto; background: #f8f9fa; color: #212529; }
h1 { color: #149ddd; border-bottom: 3px solid #149ddd; padding-bottom: 8px; }
h2 { margin-top: 30px; color: #149ddd; }
table { border-collapse: collapse; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); width: 100%; }
td, th { border: 1px solid #dee2e6; padding: 8px 12px; text-align: left; }
th { background: #149ddd; color: #fff; }
.ok { background: #d4edda; color: #155724; padding: 10px 15px; border-radius: 4px; margin: 10px 0; }
.err { background: #f8d7da; color: #721c24; padding: 10px 15px; border-radius: 4px; margin: 10px 0; }
.warn { background: #fff3cd; color: #856404; padding: 10px 15px; border-radius: 4px; margin: 10px 0; }
.form-row { margin: 8px 0; }
label { display: inline-block; min-width: 100px; font-weight: 600; }
input[type=text], input[type=password] { padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; width: 280px; font-family: Consolas, monospace; }
button { padding: 8px 16px; background: #149ddd; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
button:hover { background: #0e7ab8; }
button.danger { background: #dc3545; }
button.danger:hover { background: #b02a37; }
.mono { font-family: Consolas, monospace; }
.fmt-bcrypt { color: #dc3545; font-weight: 600; }
.fmt-sha256 { color: #198754; font-weight: 600; }
.fmt-vacio { color: #dc3545; font-weight: 600; }
.fmt-desc { color: #856404; font-weight: 600; }
</style>
</head>
<body>
<h1>Reset de passwords — Soporte ISSEMyM</h1>

<?php if ($mensaje !== ''): ?><div class="ok"><?php echo $mensaje; ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="err"><?php echo $error; ?></div><?php endif; ?>

<?php if (!empty($passwords_generados)): ?>
<h2>Passwords temporales generados</h2>
<div class="warn"><strong>Atención:</strong> copia esta tabla a un lugar seguro. Cuando cierres esta página, los passwords no se mostrarán de nuevo. Comunícalos a cada persona por canal seguro (en persona, por teléfono — no por chat/email).</div>
<table>
<tr><th>id</th><th>usuario</th><th>nombre_completo</th><th>password_temporal</th></tr>
<?php foreach ($passwords_generados as $r): ?>
<tr>
<td><?php echo htmlspecialchars($r['id']); ?></td>
<td><?php echo htmlspecialchars($r['usuario']); ?></td>
<td><?php echo htmlspecialchars($r['nombre']); ?></td>
<td class="mono"><strong><?php echo htmlspecialchars($r['pass']); ?></strong></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>

<h2>Usuarios actuales</h2>
<table>
<tr><th>id</th><th>usuario</th><th>nombre_completo</th><th>formato hash</th><th>activo</th></tr>
<?php foreach ($usuarios as $u):
    $pref = $u['prefijo'];
    if (strpos($pref, '$2') === 0) { $fmt = 'bcrypt (no funciona en prod)'; $cls = 'fmt-bcrypt'; }
    elseif ($pref === '$sha') { $fmt = 'sha256 (OK)'; $cls = 'fmt-sha256'; }
    elseif ($pref === '' || $pref === null) { $fmt = 'vacío'; $cls = 'fmt-vacio'; }
    else { $fmt = 'desconocido: ' . $pref; $cls = 'fmt-desc'; }
?>
<tr>
<td><?php echo htmlspecialchars($u['id']); ?></td>
<td><?php echo htmlspecialchars($u['usuario']); ?></td>
<td><?php echo htmlspecialchars($u['nombre_completo']); ?></td>
<td class="<?php echo $cls; ?>"><?php echo $fmt; ?></td>
<td><?php echo intval($u['activo']) === 1 ? 'SÍ' : 'no'; ?></td>
</tr>
<?php endforeach; ?>
</table>

<h2>Resetear un usuario concreto</h2>
<form method="post">
<input type="hidden" name="accion" value="individual">
<div class="form-row">
<label for="usuario">Usuario:</label>
<input type="text" id="usuario" name="usuario" required placeholder="admin">
</div>
<div class="form-row">
<label for="nuevo_pass">Nuevo password:</label>
<input type="text" id="nuevo_pass" name="nuevo_pass" required placeholder="NuevoPass123!" minlength="4">
</div>
<div class="form-row">
<button type="submit">Resetear password</button>
</div>
</form>

<h2>Resetear TODOS con passwords aleatorios</h2>
<div class="warn">Esto sobrescribe el password de TODOS los usuarios con uno aleatorio de 14 chars. Vas a recibir la tabla de passwords generados para comunicarlos. <strong>No se puede deshacer.</strong></div>
<form method="post" onsubmit="return confirm('¿Seguro que quieres resetear TODOS los usuarios con passwords aleatorios? No se puede deshacer.');">
<input type="hidden" name="accion" value="todos_aleatorios">
<div class="form-row">
<button type="submit" class="danger">Resetear todos con aleatorios</button>
</div>
</form>

<hr>
<p style="color:#6c757d;margin-top:30px">
<strong>⚠ BORRA este archivo (<code>reset_web.php</code>) del servidor cuando termines.</strong>
Mientras esté ahí, cualquiera con el token podría cambiar passwords.<br>
También cambia el token antes de subirlo (la constante <code>$TOKEN_RESET</code> arriba del todo).
</p>

</body>
</html>